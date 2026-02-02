<?php
/**
 * ================================================
 * PAGE CONVERSATION (CHAT STYLE SMS)
 * ================================================
 * Interface de messagerie style SMS avec historique complet
 */

require_once 'config/database.php';

// Vérifier que l'utilisateur est connecté
verifierConnexion();

// Vérification de l'ID du correspondant
if (!isset($_GET['avec']) || !is_numeric($_GET['avec'])) {
    header("Location: messagerie.php");
    exit();
}

$correspondant_id = (int) $_GET['avec'];
$utilisateur_id = $_SESSION['utilisateur_id'];

// Empêcher de s'envoyer des messages à soi-même
if ($correspondant_id === $utilisateur_id) {
    header("Location: messagerie.php");
    exit();
}

// Récupération des informations du correspondant
try {
    $stmt = $pdo->prepare("
        SELECT id, nom, prenom, nom_entreprise, type_compte, specialite, telephone
        FROM utilisateurs
        WHERE id = :id AND compte_actif = 1
    ");
    $stmt->execute(['id' => $correspondant_id]);
    $correspondant = $stmt->fetch();

    if (!$correspondant) {
        header("Location: messagerie.php");
        exit();
    }
} catch (PDOException $e) {
    header("Location: messagerie.php");
    exit();
}

// Récupérer TOUS les messages de la conversation (historique complet)
try {
    $stmtMessages = $pdo->prepare("
        SELECT m.*,
               exp.nom as exp_nom, exp.prenom as exp_prenom,
               dest.nom as dest_nom, dest.prenom as dest_prenom
        FROM messages m
        JOIN utilisateurs exp ON m.id_expediteur = exp.id
        JOIN utilisateurs dest ON m.id_destinataire = dest.id
        WHERE (m.id_expediteur = :user1 AND m.id_destinataire = :correspondant1)
           OR (m.id_expediteur = :correspondant2 AND m.id_destinataire = :user2)
        ORDER BY m.date_envoi ASC
    ");
    $stmtMessages->execute([
        'user1' => $utilisateur_id,
        'correspondant1' => $correspondant_id,
        'correspondant2' => $correspondant_id,
        'user2' => $utilisateur_id
    ]);
    $messages = $stmtMessages->fetchAll();
} catch (PDOException $e) {
    $messages = [];
}

// Marquer les messages reçus comme lus
try {
    $stmtLu = $pdo->prepare("
        UPDATE messages SET lu = TRUE
        WHERE id_expediteur = :correspondant AND id_destinataire = :utilisateur AND lu = FALSE
    ");
    $stmtLu->execute([
        'correspondant' => $correspondant_id,
        'utilisateur' => $utilisateur_id
    ]);
} catch (PDOException $e) {
    // Silencieux
}

// Génération du token CSRF
$csrf_token = genererTokenCSRF();

// Fonction pour formater la date des messages
function formatDateMessage($date) {
    $timestamp = strtotime($date);
    $aujourdhui = strtotime('today');
    $hier = strtotime('yesterday');

    if ($timestamp >= $aujourdhui) {
        return "Aujourd'hui";
    } elseif ($timestamp >= $hier) {
        return "Hier";
    } else {
        return date('d F Y', $timestamp);
    }
}

// Grouper les messages par jour
$messagesParJour = [];
foreach ($messages as $msg) {
    $jour = date('Y-m-d', strtotime($msg['date_envoi']));
    if (!isset($messagesParJour[$jour])) {
        $messagesParJour[$jour] = [];
    }
    $messagesParJour[$jour][] = $msg;
}

// Dernier ID de message pour le polling
$dernierMessageId = 0;
if (!empty($messages)) {
    $dernierMessageId = end($messages)['id'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Conversation - <?= securiser($correspondant['prenom']) ?> <?= securiser($correspondant['nom']) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Style SMS spécifique */
        .sms-container {
            max-width: 800px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            height: calc(100vh - 80px);
        }

        .sms-header {
            background: var(--couleur-blanc);
            padding: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            border-bottom: 1px solid #e0e0e0;
            position: sticky;
            top: 60px;
            z-index: 100;
        }

        .sms-back {
            font-size: 1.5rem;
            color: var(--couleur-primaire);
            text-decoration: none;
            padding: 0.5rem;
        }

        .sms-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--couleur-primaire);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1rem;
        }

        .sms-contact-info {
            flex: 1;
        }

        .sms-contact-info h2 {
            font-size: 1.1rem;
            margin: 0;
            color: var(--couleur-texte);
        }

        .sms-contact-info p {
            font-size: 0.85rem;
            color: var(--couleur-texte-clair);
            margin: 0;
        }

        .sms-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
            background: #f5f5f5;
            display: flex;
            flex-direction: column;
        }

        .sms-date-separator {
            text-align: center;
            margin: 1.5rem 0 1rem;
            position: relative;
        }

        .sms-date-separator span {
            background: #e0e0e0;
            padding: 0.35rem 1rem;
            border-radius: 15px;
            font-size: 0.8rem;
            color: #666;
        }

        .sms-bubble {
            max-width: 75%;
            padding: 0.75rem 1rem;
            margin: 0.25rem 0;
            border-radius: 18px;
            position: relative;
            word-wrap: break-word;
            line-height: 1.4;
        }

        .sms-bubble.sent {
            align-self: flex-end;
            background: var(--couleur-primaire);
            color: white;
            border-bottom-right-radius: 4px;
            margin-left: 25%;
        }

        .sms-bubble.received {
            align-self: flex-start;
            background: white;
            color: var(--couleur-texte);
            border-bottom-left-radius: 4px;
            margin-right: 25%;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }

        .sms-bubble .sms-time {
            font-size: 0.7rem;
            margin-top: 0.35rem;
            opacity: 0.7;
        }

        .sms-bubble.sent .sms-time {
            text-align: right;
            color: rgba(255,255,255,0.8);
        }

        .sms-bubble.received .sms-time {
            color: #999;
        }

        .sms-bubble .sms-status {
            display: inline-block;
            margin-left: 0.25rem;
        }

        .sms-empty {
            text-align: center;
            padding: 3rem 1rem;
            color: #999;
        }

        .sms-empty p {
            margin: 0.5rem 0;
        }

        .sms-input-container {
            background: white;
            padding: 0.75rem;
            border-top: 1px solid #e0e0e0;
            display: flex;
            gap: 0.75rem;
            align-items: flex-end;
        }

        .sms-input {
            flex: 1;
            border: 1px solid #ddd;
            border-radius: 20px;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            resize: none;
            max-height: 120px;
            min-height: 44px;
            line-height: 1.4;
            font-family: inherit;
        }

        .sms-input:focus {
            outline: none;
            border-color: var(--couleur-primaire);
        }

        .sms-send-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--couleur-primaire);
            color: white;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
            flex-shrink: 0;
        }

        .sms-send-btn:hover {
            background: var(--couleur-primaire-hover);
        }

        .sms-send-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .sms-send-btn svg {
            width: 20px;
            height: 20px;
        }

        /* Animation pour les nouveaux messages */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .sms-bubble.new {
            animation: slideIn 0.3s ease;
        }

        /* Indicateur de frappe */
        .typing-indicator {
            display: none;
            padding: 0.5rem 1rem;
            color: #999;
            font-size: 0.85rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sms-container {
                height: calc(100vh - 60px);
            }

            .sms-bubble {
                max-width: 85%;
            }

            .sms-bubble.sent {
                margin-left: 15%;
            }

            .sms-bubble.received {
                margin-right: 15%;
            }

            header {
                display: none;
            }

            .sms-header {
                top: 0;
            }
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">ArtisanConnect</a>
            <ul class="nav-links">
                <li><a href="index.php">Accueil</a></li>
                <li><a href="artisans.php">Artisans</a></li>
                <li><a href="dashboard.php">Mon espace</a></li>
                <li><a href="deconnexion.php">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <div class="sms-container">
        <!-- En-tête de conversation -->
        <div class="sms-header">
            <a href="messagerie.php" class="sms-back">&larr;</a>
            <div class="sms-avatar">
                <?= strtoupper(substr($correspondant['prenom'], 0, 1)) ?><?= strtoupper(substr($correspondant['nom'], 0, 1)) ?>
            </div>
            <div class="sms-contact-info">
                <h2>
                    <?php if ($correspondant['type_compte'] === 'artisan' && !empty($correspondant['nom_entreprise'])): ?>
                        <?= securiser($correspondant['nom_entreprise']) ?>
                    <?php else: ?>
                        <?= securiser($correspondant['prenom']) ?> <?= securiser($correspondant['nom']) ?>
                    <?php endif; ?>
                </h2>
                <?php if (!empty($correspondant['specialite'])): ?>
                    <p><?= securiser($correspondant['specialite']) ?></p>
                <?php elseif ($correspondant['type_compte'] === 'client'): ?>
                    <p>Client</p>
                <?php endif; ?>
            </div>
            <?php if ($correspondant['type_compte'] === 'artisan'): ?>
                <a href="profil-artisan.php?id=<?= $correspondant['id'] ?>" class="btn btn-secondary" style="width: auto; padding: 0.5rem 1rem; font-size: 0.9rem;">
                    Profil
                </a>
            <?php endif; ?>
        </div>

        <!-- Zone des messages -->
        <div class="sms-messages" id="smsMessages">
            <?php if (empty($messages)): ?>
                <div class="sms-empty" id="emptyState">
                    <p><strong>Nouvelle conversation</strong></p>
                    <p>Envoyez un message pour commencer la discussion avec <?= securiser($correspondant['prenom']) ?>.</p>
                </div>
            <?php else: ?>
                <?php
                $dernierJour = '';
                foreach ($messages as $msg):
                    $jour = date('Y-m-d', strtotime($msg['date_envoi']));
                    $estExpediteur = ($msg['id_expediteur'] == $utilisateur_id);

                    // Afficher le séparateur de date si nouveau jour
                    if ($jour !== $dernierJour):
                        $dernierJour = $jour;
                ?>
                    <div class="sms-date-separator">
                        <span><?= formatDateMessage($msg['date_envoi']) ?></span>
                    </div>
                <?php endif; ?>

                    <div class="sms-bubble <?= $estExpediteur ? 'sent' : 'received' ?>" data-id="<?= $msg['id'] ?>">
                        <div class="sms-content"><?= nl2br(securiser($msg['contenu'])) ?></div>
                        <div class="sms-time">
                            <?= date('H:i', strtotime($msg['date_envoi'])) ?>
                            <?php if ($estExpediteur): ?>
                                <span class="sms-status"><?= $msg['lu'] ? '&#10003;&#10003;' : '&#10003;' ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Zone de saisie -->
        <div class="sms-input-container">
            <textarea
                class="sms-input"
                id="messageInput"
                placeholder="Votre message..."
                rows="1"
            ></textarea>
            <button type="button" class="sms-send-btn" id="sendBtn" title="Envoyer">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 2L11 13M22 2L15 22L11 13M22 2L2 9L11 13"/>
                </svg>
            </button>
        </div>
    </div>

    <script>
        // Configuration
        const correspondantId = <?= $correspondant_id ?>;
        const utilisateurId = <?= $utilisateur_id ?>;
        const csrfToken = '<?= $csrf_token ?>';
        let dernierMessageId = <?= $dernierMessageId ?>;
        let pollingInterval = null;
        let isEnvoiEnCours = false;

        // Éléments DOM
        const smsMessages = document.getElementById('smsMessages');
        const messageInput = document.getElementById('messageInput');
        const sendBtn = document.getElementById('sendBtn');
        const emptyState = document.getElementById('emptyState');

        // Scroll vers le bas au chargement
        function scrollToBottom(smooth = false) {
            if (smooth) {
                smsMessages.scrollTo({
                    top: smsMessages.scrollHeight,
                    behavior: 'smooth'
                });
            } else {
                smsMessages.scrollTop = smsMessages.scrollHeight;
            }
        }

        // Scroll initial
        scrollToBottom();

        // Auto-resize du textarea
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });

        // Formater la date pour le séparateur
        function formatDateSeparator(dateStr) {
            const date = new Date(dateStr);
            const aujourdhui = new Date();
            aujourdhui.setHours(0, 0, 0, 0);

            const hier = new Date(aujourdhui);
            hier.setDate(hier.getDate() - 1);

            const dateCompare = new Date(date);
            dateCompare.setHours(0, 0, 0, 0);

            if (dateCompare.getTime() === aujourdhui.getTime()) {
                return "Aujourd'hui";
            } else if (dateCompare.getTime() === hier.getTime()) {
                return "Hier";
            } else {
                return date.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });
            }
        }

        // Ajouter un message à l'interface
        function ajouterMessage(msg, animate = true) {
            // Supprimer l'état vide si présent
            if (emptyState) {
                emptyState.remove();
            }

            const estExpediteur = (msg.id_expediteur == utilisateurId);
            const dateMsg = new Date(msg.date_envoi);
            const heures = dateMsg.getHours().toString().padStart(2, '0');
            const minutes = dateMsg.getMinutes().toString().padStart(2, '0');

            // Vérifier si on doit ajouter un séparateur de date
            const jourMsg = msg.date_envoi.split(' ')[0];
            const dernierBubble = smsMessages.querySelector('.sms-bubble:last-child');
            let dernierJour = '';

            if (dernierBubble) {
                const derniereDateSep = smsMessages.querySelector('.sms-date-separator:last-of-type');
                // Chercher le jour du dernier message
                const allBubbles = smsMessages.querySelectorAll('.sms-bubble');
                if (allBubbles.length > 0) {
                    const lastBubbleDate = allBubbles[allBubbles.length - 1].dataset.date;
                    if (lastBubbleDate) {
                        dernierJour = lastBubbleDate.split(' ')[0];
                    }
                }
            }

            // Ajouter séparateur de date si nécessaire
            if (jourMsg !== dernierJour && dernierJour !== '') {
                const separator = document.createElement('div');
                separator.className = 'sms-date-separator';
                separator.innerHTML = `<span>${formatDateSeparator(msg.date_envoi)}</span>`;
                smsMessages.appendChild(separator);
            }

            // Créer la bulle de message
            const bubble = document.createElement('div');
            bubble.className = `sms-bubble ${estExpediteur ? 'sent' : 'received'}${animate ? ' new' : ''}`;
            bubble.dataset.id = msg.id;
            bubble.dataset.date = msg.date_envoi;

            const contenuEchappe = escapeHtml(msg.contenu).replace(/\n/g, '<br>');

            bubble.innerHTML = `
                <div class="sms-content">${contenuEchappe}</div>
                <div class="sms-time">
                    ${heures}:${minutes}
                    ${estExpediteur ? '<span class="sms-status">&#10003;</span>' : ''}
                </div>
            `;

            smsMessages.appendChild(bubble);
            scrollToBottom(true);
        }

        // Échapper le HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Envoyer un message
        async function envoyerMessage() {
            const contenu = messageInput.value.trim();
            if (!contenu || isEnvoiEnCours) return;

            isEnvoiEnCours = true;
            sendBtn.disabled = true;

            try {
                const response = await fetch('api/messages.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'envoyer',
                        destinataire: correspondantId,
                        contenu: contenu,
                        csrf_token: csrfToken
                    })
                });

                const data = await response.json();

                if (data.success) {
                    messageInput.value = '';
                    messageInput.style.height = 'auto';

                    // Ajouter le message envoyé immédiatement
                    if (data.nouveau_message) {
                        ajouterMessage(data.nouveau_message);
                        dernierMessageId = data.nouveau_message.id;
                    }
                } else {
                    alert(data.message || 'Erreur lors de l\'envoi du message');
                }
            } catch (error) {
                console.error('Erreur:', error);
                alert('Erreur de connexion au serveur');
            } finally {
                isEnvoiEnCours = false;
                sendBtn.disabled = false;
                messageInput.focus();
            }
        }

        // Charger les nouveaux messages (polling)
        async function chargerNouveauxMessages() {
            try {
                const response = await fetch(`api/messages.php?action=lire&avec=${correspondantId}&depuis=${dernierMessageId}`);
                const data = await response.json();

                if (data.success && data.messages && data.messages.length > 0) {
                    data.messages.forEach(msg => {
                        // Vérifier que le message n'existe pas déjà
                        if (!document.querySelector(`.sms-bubble[data-id="${msg.id}"]`)) {
                            ajouterMessage(msg);
                            if (msg.id > dernierMessageId) {
                                dernierMessageId = msg.id;
                            }
                        }
                    });
                }
            } catch (error) {
                console.error('Erreur polling:', error);
            }
        }

        // Événements
        sendBtn.addEventListener('click', envoyerMessage);

        messageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                envoyerMessage();
            }
        });

        // Démarrer le polling
        pollingInterval = setInterval(chargerNouveauxMessages, 3000);

        // Arrêter le polling quand on quitte
        window.addEventListener('beforeunload', function() {
            if (pollingInterval) {
                clearInterval(pollingInterval);
            }
        });

        // Focus sur l'input au chargement
        messageInput.focus();
    </script>
</body>
</html>
