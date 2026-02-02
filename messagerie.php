<?php
/**
 * ================================================
 * PAGE MESSAGERIE (LISTE DES CONVERSATIONS)
 * ================================================
 * Liste des conversations style SMS/WhatsApp
 */

require_once 'config/database.php';

// Vérifier que l'utilisateur est connecté
verifierConnexion();

$utilisateur_id = $_SESSION['utilisateur_id'];

// Récupération des conversations avec le dernier message
try {
    $stmt = $pdo->prepare("
        SELECT
            u.id,
            u.nom,
            u.prenom,
            u.nom_entreprise,
            u.type_compte,
            u.specialite,
            (
                SELECT contenu FROM messages m2
                WHERE (m2.id_expediteur = u.id AND m2.id_destinataire = :user_id1)
                   OR (m2.id_expediteur = :user_id2 AND m2.id_destinataire = u.id)
                ORDER BY m2.date_envoi DESC LIMIT 1
            ) as dernier_message,
            (
                SELECT date_envoi FROM messages m3
                WHERE (m3.id_expediteur = u.id AND m3.id_destinataire = :user_id3)
                   OR (m3.id_expediteur = :user_id4 AND m3.id_destinataire = u.id)
                ORDER BY m3.date_envoi DESC LIMIT 1
            ) as date_dernier_message,
            (
                SELECT id_expediteur FROM messages m4
                WHERE (m4.id_expediteur = u.id AND m4.id_destinataire = :user_id5)
                   OR (m4.id_expediteur = :user_id6 AND m4.id_destinataire = u.id)
                ORDER BY m4.date_envoi DESC LIMIT 1
            ) as dernier_expediteur,
            (
                SELECT COUNT(*) FROM messages m5
                WHERE m5.id_expediteur = u.id AND m5.id_destinataire = :user_id7 AND m5.lu = FALSE
            ) as non_lus
        FROM utilisateurs u
        WHERE u.id IN (
            SELECT DISTINCT
                CASE
                    WHEN id_expediteur = :user_id8 THEN id_destinataire
                    ELSE id_expediteur
                END
            FROM messages
            WHERE id_expediteur = :user_id9 OR id_destinataire = :user_id10
        )
        ORDER BY date_dernier_message DESC
    ");
    $stmt->execute([
        'user_id1' => $utilisateur_id,
        'user_id2' => $utilisateur_id,
        'user_id3' => $utilisateur_id,
        'user_id4' => $utilisateur_id,
        'user_id5' => $utilisateur_id,
        'user_id6' => $utilisateur_id,
        'user_id7' => $utilisateur_id,
        'user_id8' => $utilisateur_id,
        'user_id9' => $utilisateur_id,
        'user_id10' => $utilisateur_id
    ]);
    $conversations = $stmt->fetchAll();
} catch (PDOException $e) {
    $conversations = [];
    $erreur = "Erreur lors de la récupération des conversations.";
}

// Compter le total de messages non lus
$totalNonLus = 0;
foreach ($conversations as $conv) {
    $totalNonLus += $conv['non_lus'];
}

// Fonction pour formater la date du dernier message
function formatDateConversation($date) {
    if (!$date) return '';

    $timestamp = strtotime($date);
    $aujourdhui = strtotime('today');
    $hier = strtotime('yesterday');
    $debutSemaine = strtotime('monday this week');

    if ($timestamp >= $aujourdhui) {
        return date('H:i', $timestamp);
    } elseif ($timestamp >= $hier) {
        return 'Hier';
    } elseif ($timestamp >= $debutSemaine) {
        $jours = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
        return $jours[date('w', $timestamp)];
    } else {
        return date('d/m/Y', $timestamp);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messagerie - ArtisanConnect</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .messagerie-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .messagerie-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding: 0 0.5rem;
        }

        .messagerie-header h1 {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .total-non-lus {
            background: var(--couleur-secondaire);
            color: white;
            padding: 0.25rem 0.6rem;
            border-radius: 20px;
            font-size: 0.9rem;
        }

        .conversations-list {
            background: var(--couleur-blanc);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--ombre-legere);
        }

        .conversation-link {
            display: flex;
            align-items: center;
            padding: 1rem;
            text-decoration: none;
            color: var(--couleur-texte);
            border-bottom: 1px solid #f0f0f0;
            transition: background 0.2s;
        }

        .conversation-link:last-child {
            border-bottom: none;
        }

        .conversation-link:hover {
            background: #f8f9fa;
            text-decoration: none;
        }

        .conversation-link.has-unread {
            background: #e3f2fd;
        }

        .conv-avatar {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            background: var(--couleur-primaire);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
            flex-shrink: 0;
            margin-right: 1rem;
        }

        .conv-content {
            flex: 1;
            min-width: 0;
        }

        .conv-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.25rem;
        }

        .conv-name {
            font-weight: 600;
            font-size: 1rem;
            color: var(--couleur-texte);
        }

        .conv-time {
            font-size: 0.8rem;
            color: var(--couleur-texte-clair);
            flex-shrink: 0;
            margin-left: 0.5rem;
        }

        .conv-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .conv-preview {
            font-size: 0.9rem;
            color: var(--couleur-texte-clair);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            flex: 1;
        }

        .conv-preview .vous {
            color: var(--couleur-texte);
        }

        .conv-badge {
            background: var(--couleur-secondaire);
            color: white;
            padding: 0.2rem 0.5rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: bold;
            flex-shrink: 0;
            margin-left: 0.5rem;
            min-width: 20px;
            text-align: center;
        }

        .conv-specialite {
            font-size: 0.8rem;
            color: var(--couleur-primaire);
        }

        .empty-conversations {
            text-align: center;
            padding: 3rem 1rem;
        }

        .empty-conversations p {
            color: var(--couleur-texte-clair);
            margin-bottom: 1rem;
        }

        .empty-conversations .btn {
            width: auto;
            display: inline-block;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .conv-avatar {
                width: 50px;
                height: 50px;
                font-size: 1rem;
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

    <div class="container">
        <div class="messagerie-container">
            <div class="messagerie-header">
                <h1>
                    Messages
                    <?php if ($totalNonLus > 0): ?>
                        <span class="total-non-lus"><?= $totalNonLus ?></span>
                    <?php endif; ?>
                </h1>
            </div>

            <?php if (isset($erreur)): ?>
                <div class="alert alert-error"><?= securiser($erreur) ?></div>
            <?php endif; ?>

            <?php if (empty($conversations)): ?>
                <div class="card empty-conversations">
                    <p><strong>Aucune conversation</strong></p>
                    <p>Vous n'avez pas encore de messages.</p>
                    <?php if (estClient()): ?>
                        <a href="artisans.php" class="btn btn-primary">Trouver un artisan</a>
                    <?php else: ?>
                        <p>Les clients pourront vous contacter depuis votre profil.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="conversations-list">
                    <?php foreach ($conversations as $conv): ?>
                        <a href="conversation.php?avec=<?= $conv['id'] ?>" class="conversation-link <?= $conv['non_lus'] > 0 ? 'has-unread' : '' ?>">
                            <div class="conv-avatar">
                                <?= strtoupper(substr($conv['prenom'], 0, 1)) ?><?= strtoupper(substr($conv['nom'], 0, 1)) ?>
                            </div>
                            <div class="conv-content">
                                <div class="conv-top">
                                    <span class="conv-name">
                                        <?php if ($conv['type_compte'] === 'artisan' && !empty($conv['nom_entreprise'])): ?>
                                            <?= securiser($conv['nom_entreprise']) ?>
                                        <?php else: ?>
                                            <?= securiser($conv['prenom']) ?> <?= securiser($conv['nom']) ?>
                                        <?php endif; ?>
                                    </span>
                                    <span class="conv-time"><?= formatDateConversation($conv['date_dernier_message']) ?></span>
                                </div>
                                <div class="conv-bottom">
                                    <span class="conv-preview">
                                        <?php if ($conv['dernier_expediteur'] == $utilisateur_id): ?>
                                            <span class="vous">Vous : </span>
                                        <?php endif; ?>
                                        <?= securiser(mb_substr($conv['dernier_message'], 0, 50)) ?><?= mb_strlen($conv['dernier_message']) > 50 ? '...' : '' ?>
                                    </span>
                                    <?php if ($conv['non_lus'] > 0): ?>
                                        <span class="conv-badge"><?= $conv['non_lus'] ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($conv['specialite'])): ?>
                                    <span class="conv-specialite"><?= securiser($conv['specialite']) ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>&copy; <?= date('Y') ?> ArtisanConnect - Tous droits réservés</p>
    </footer>
</body>
</html>
