<?php
/**
 * ================================================
 * PAGE PROFIL ARTISAN
 * ================================================
 * Affiche le profil détaillé d'un artisan avec option de prise de RDV
 */

require_once 'config/database.php';

// Vérification de l'ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: artisans.php");
    exit();
}

$artisan_id = (int) $_GET['id'];

// Récupération des informations de l'artisan
try {
    $stmt = $pdo->prepare("
        SELECT id, nom, prenom, email, telephone, nom_entreprise, specialite,
               description, adresse, code_postal, ville, date_inscription
        FROM utilisateurs
        WHERE id = :id AND type_compte = 'artisan' AND compte_actif = 1
    ");
    $stmt->execute(['id' => $artisan_id]);
    $artisan = $stmt->fetch();

    if (!$artisan) {
        header("Location: artisans.php");
        exit();
    }
} catch (PDOException $e) {
    header("Location: artisans.php");
    exit();
}

// Comptage des rendez-vous terminés (statistique)
try {
    $stmtRdv = $pdo->prepare("SELECT COUNT(*) FROM rendez_vous WHERE id_artisan = :id AND statut = 'termine'");
    $stmtRdv->execute(['id' => $artisan_id]);
    $nbRdvTermines = $stmtRdv->fetchColumn();
} catch (PDOException $e) {
    $nbRdvTermines = 0;
}

// Récupération des avis et de la note moyenne
try {
    $stmtNote = $pdo->prepare("
        SELECT ROUND(AVG(a.note), 1) as moyenne, COUNT(*) as total
        FROM avis a
        WHERE a.id_artisan = :id
    ");
    $stmtNote->execute(['id' => $artisan_id]);
    $noteMoyenne = $stmtNote->fetch();

    $stmtAvis = $pdo->prepare("
        SELECT a.note, a.commentaire, a.date_avis,
               u.prenom, u.nom
        FROM avis a
        JOIN utilisateurs u ON a.id_client = u.id
        WHERE a.id_artisan = :id
        ORDER BY a.date_avis DESC
    ");
    $stmtAvis->execute(['id' => $artisan_id]);
    $avis = $stmtAvis->fetchAll();
} catch (PDOException $e) {
    $noteMoyenne = ['moyenne' => null, 'total' => 0];
    $avis = [];
}

// Vérifier si le client connecté peut laisser un avis
$peutLaisserAvis = false;
$aDejaLaisseAvis = false;
$monAvis = null;
if (estConnecte() && estClient()) {
    try {
        // A-t-il eu un RDV terminé ?
        $stmtElig = $pdo->prepare("
            SELECT COUNT(*) FROM rendez_vous
            WHERE id_client = :client AND id_artisan = :artisan AND statut = 'termine'
        ");
        $stmtElig->execute(['client' => $_SESSION['utilisateur_id'], 'artisan' => $artisan_id]);
        $peutLaisserAvis = $stmtElig->fetchColumn() > 0;

        // A-t-il déjà laissé un avis ?
        $stmtMonAvis = $pdo->prepare("SELECT * FROM avis WHERE id_client = :client AND id_artisan = :artisan");
        $stmtMonAvis->execute(['client' => $_SESSION['utilisateur_id'], 'artisan' => $artisan_id]);
        $monAvis = $stmtMonAvis->fetch();
        $aDejaLaisseAvis = (bool) $monAvis;
    } catch (PDOException $e) {
        // Silencieux
    }
}

// Génération du token CSRF pour le formulaire d'avis
$csrf_token = genererTokenCSRF();

// Fonction helper pour afficher des étoiles
function etoiles($note, $max = 5) {
    $html = '';
    for ($i = 1; $i <= $max; $i++) {
        $html .= '<span style="color: ' . ($i <= $note ? '#FFC107' : '#DDD') . '; font-size: 1.2rem;">&#9733;</span>';
    }
    return $html;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= securiser($artisan['nom_entreprise'] ?: $artisan['prenom'] . ' ' . $artisan['nom']) ?> - ArtisanConnect</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .etoiles-interactives {
            display: flex;
            gap: 0.25rem;
            flex-direction: row-reverse;
            justify-content: flex-end;
        }

        .etoiles-interactives input {
            display: none;
        }

        .etoiles-interactives label {
            font-size: 2rem;
            color: #DDD;
            cursor: pointer;
            transition: color 0.1s;
        }

        .etoiles-interactives label:hover,
        .etoiles-interactives label:hover ~ label,
        .etoiles-interactives input:checked ~ label {
            color: #FFC107;
        }

        .avis-item {
            border-bottom: 1px solid #f0f0f0;
            padding: 1rem 0;
        }

        .avis-item:last-child {
            border-bottom: none;
        }

        .avis-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .note-moyenne {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.5rem;
        }

        .note-chiffre {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--couleur-primaire);
            line-height: 1;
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
                <?php if (estConnecte()): ?>
                    <li><a href="dashboard.php">Mon espace</a></li>
                    <li><a href="deconnexion.php">Déconnexion</a></li>
                <?php else: ?>
                    <li><a href="connexion.php">Connexion</a></li>
                    <li><a href="inscription.php">Inscription</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <div class="container">
        <!-- Lien retour -->
        <p style="margin-bottom: 1rem;">
            <a href="artisans.php">&larr; Retour à la liste des artisans</a>
        </p>

        <!-- En-tête du profil -->
        <div class="profil-header card">
            <div class="profil-info">
                <h1><?= securiser($artisan['nom_entreprise'] ?: $artisan['prenom'] . ' ' . $artisan['nom']) ?></h1>
                <p class="profil-nom"><?= securiser($artisan['prenom']) ?> <?= securiser($artisan['nom']) ?></p>

                <?php if (!empty($artisan['specialite'])): ?>
                    <span class="specialite-badge"><?= securiser($artisan['specialite']) ?></span>
                <?php endif; ?>

                <?php if ($noteMoyenne['total'] > 0): ?>
                    <div style="margin-top: 0.75rem;">
                        <?= etoiles(round($noteMoyenne['moyenne'])) ?>
                        <span style="color: var(--couleur-texte-clair); margin-left: 0.5rem;">
                            <?= $noteMoyenne['moyenne'] ?>/5 (<?= $noteMoyenne['total'] ?> avis)
                        </span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($artisan['ville'])): ?>
                    <p style="margin-top: 1rem; color: var(--couleur-texte-clair);">
                        📍 <?= securiser($artisan['ville']) ?><?= !empty($artisan['code_postal']) ? ' (' . securiser($artisan['code_postal']) . ')' : '' ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="profil-actions">
                <?php if (estConnecte() && estClient()): ?>
                    <a href="prendre-rdv.php?artisan=<?= $artisan['id'] ?>" class="btn btn-primary">
                        Prendre rendez-vous
                    </a>
                    <a href="conversation.php?avec=<?= $artisan['id'] ?>" class="btn btn-secondary" style="margin-top: 0.5rem;">
                        Envoyer un message
                    </a>
                <?php elseif (!estConnecte()): ?>
                    <p style="color: var(--couleur-texte-clair); margin-bottom: 1rem;">
                        Connectez-vous pour contacter cet artisan
                    </p>
                    <a href="connexion.php" class="btn btn-primary">Se connecter</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="grid" style="margin-top: 2rem;">
            <!-- Description -->
            <div class="card">
                <h3>À propos</h3>
                <?php if (!empty($artisan['description'])): ?>
                    <p style="white-space: pre-line;"><?= securiser($artisan['description']) ?></p>
                <?php else: ?>
                    <p style="color: var(--couleur-texte-clair);">Aucune description disponible.</p>
                <?php endif; ?>
            </div>

            <!-- Informations de contact -->
            <div class="card">
                <h3>Informations</h3>

                <?php if (!empty($artisan['telephone'])): ?>
                    <p><strong>Téléphone :</strong> <?= securiser($artisan['telephone']) ?></p>
                <?php endif; ?>

                <?php if (!empty($artisan['adresse'])): ?>
                    <p><strong>Adresse :</strong><br>
                        <?= securiser($artisan['adresse']) ?><br>
                        <?= securiser($artisan['code_postal']) ?> <?= securiser($artisan['ville']) ?>
                    </p>
                <?php endif; ?>

                <p style="margin-top: 1rem; color: var(--couleur-texte-clair);">
                    <strong>Membre depuis :</strong> <?= date('F Y', strtotime($artisan['date_inscription'])) ?>
                </p>

                <?php if ($nbRdvTermines > 0): ?>
                    <p style="margin-top: 0.5rem; color: var(--couleur-texte-clair);">
                        <strong>Interventions réalisées :</strong> <?= $nbRdvTermines ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Section avis et notation -->
        <div class="card" style="margin-top: 2rem;">
            <h3>Avis clients</h3>

            <?php if ($noteMoyenne['total'] > 0): ?>
                <div class="note-moyenne" style="margin-bottom: 1.5rem;">
                    <div class="note-chiffre"><?= $noteMoyenne['moyenne'] ?></div>
                    <div>
                        <?= etoiles(round($noteMoyenne['moyenne'])) ?>
                        <p style="color: var(--couleur-texte-clair); font-size: 0.9rem;"><?= $noteMoyenne['total'] ?> avis</p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Formulaire pour laisser un avis -->
            <?php if ($peutLaisserAvis): ?>
                <div id="formulaire-avis" style="background: var(--couleur-fond); padding: 1.5rem; border-radius: var(--border-radius); margin-bottom: 1.5rem;">
                    <h4 style="margin-bottom: 1rem;">
                        <?= $aDejaLaisseAvis ? 'Modifier votre avis' : 'Laisser un avis' ?>
                    </h4>
                    <div id="avis-notification" class="alert" style="display: none;"></div>

                    <div class="form-group">
                        <label>Votre note</label>
                        <div class="etoiles-interactives" id="ratingStars">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="note" id="star<?= $i ?>" value="<?= $i ?>"
                                       <?= ($aDejaLaisseAvis && $monAvis['note'] == $i) ? 'checked' : '' ?>>
                                <label for="star<?= $i ?>">&#9733;</label>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="commentaire">Commentaire <small style="color: var(--couleur-texte-clair);">(optionnel)</small></label>
                        <textarea id="commentaire" rows="3" placeholder="Partagez votre expérience..."><?= $aDejaLaisseAvis ? securiser($monAvis['commentaire']) : '' ?></textarea>
                    </div>

                    <button type="button" class="btn btn-primary" style="width: auto;" onclick="soumettreAvis()">
                        <?= $aDejaLaisseAvis ? 'Mettre à jour mon avis' : 'Publier mon avis' ?>
                    </button>
                </div>
            <?php elseif (estConnecte() && estClient()): ?>
                <p style="color: var(--couleur-texte-clair); margin-bottom: 1.5rem; font-style: italic;">
                    Vous pourrez laisser un avis après avoir eu un rendez-vous terminé avec cet artisan.
                </p>
            <?php elseif (!estConnecte()): ?>
                <p style="color: var(--couleur-texte-clair); margin-bottom: 1.5rem;">
                    <a href="connexion.php">Connectez-vous</a> pour laisser un avis.
                </p>
            <?php endif; ?>

            <!-- Liste des avis -->
            <?php if (empty($avis)): ?>
                <p style="color: var(--couleur-texte-clair);">Aucun avis pour le moment.</p>
            <?php else: ?>
                <div id="liste-avis">
                    <?php foreach ($avis as $a): ?>
                        <div class="avis-item">
                            <div class="avis-header">
                                <div>
                                    <strong><?= securiser($a['prenom']) ?> <?= securiser(mb_substr($a['nom'], 0, 1)) ?>.</strong>
                                    <?= etoiles($a['note']) ?>
                                </div>
                                <span style="color: var(--couleur-texte-clair); font-size: 0.85rem;">
                                    <?= date('d/m/Y', strtotime($a['date_avis'])) ?>
                                </span>
                            </div>
                            <?php if (!empty($a['commentaire'])): ?>
                                <p style="color: var(--couleur-texte-clair);"><?= securiser($a['commentaire']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Section de prise de RDV rapide pour les clients connectés -->
        <?php if (estConnecte() && estClient()): ?>
            <div class="card" style="margin-top: 2rem; text-align: center; background: var(--couleur-fond);">
                <h3>Besoin de cet artisan ?</h3>
                <p style="margin: 1rem 0;">Réservez un rendez-vous en quelques clics.</p>
                <a href="prendre-rdv.php?artisan=<?= $artisan['id'] ?>" class="btn btn-primary" style="width: auto; padding: 1rem 2rem;">
                    Prendre rendez-vous maintenant
                </a>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; <?= date('Y') ?> ArtisanConnect - Tous droits réservés</p>
    </footer>

    <?php if ($peutLaisserAvis): ?>
    <script>
        const artisanId = <?= $artisan_id ?>;
        const csrfToken = '<?= $csrf_token ?>';

        async function soumettreAvis() {
            const noteInput = document.querySelector('input[name="note"]:checked');
            if (!noteInput) {
                alert('Veuillez sélectionner une note.');
                return;
            }

            const note = parseInt(noteInput.value);
            const commentaire = document.getElementById('commentaire').value.trim();
            const notif = document.getElementById('avis-notification');

            try {
                const response = await fetch('api/avis.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ csrf_token: csrfToken, artisan_id: artisanId, note, commentaire })
                });

                const data = await response.json();
                notif.style.display = 'block';

                if (data.success) {
                    notif.className = 'alert alert-success';
                    notif.textContent = data.message;
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    notif.className = 'alert alert-error';
                    notif.textContent = data.message;
                }
            } catch (e) {
                notif.style.display = 'block';
                notif.className = 'alert alert-error';
                notif.textContent = 'Erreur de connexion au serveur.';
            }
        }
    </script>
    <?php endif; ?>
</body>
</html>
