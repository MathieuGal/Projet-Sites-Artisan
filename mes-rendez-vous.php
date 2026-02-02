<?php
/**
 * ================================================
 * PAGE MES RENDEZ-VOUS
 * ================================================
 * Affiche et permet de gérer les rendez-vous (client ET artisan)
 */

require_once 'config/database.php';

// Vérifier que l'utilisateur est connecté
verifierConnexion();

$utilisateur_id = $_SESSION['utilisateur_id'];
$est_artisan = estArtisan();

// Récupération des rendez-vous selon le type d'utilisateur
try {
    if ($est_artisan) {
        // Pour un artisan : récupérer les RDV où il est l'artisan
        $stmt = $pdo->prepare("
            SELECT r.*, u.nom, u.prenom, u.email, u.telephone
            FROM rendez_vous r
            JOIN utilisateurs u ON r.id_client = u.id
            WHERE r.id_artisan = :id
            ORDER BY
                CASE r.statut
                    WHEN 'en_attente' THEN 1
                    WHEN 'confirme' THEN 2
                    WHEN 'termine' THEN 3
                    WHEN 'annule' THEN 4
                END,
                r.date_rendez_vous ASC
        ");
    } else {
        // Pour un client : récupérer les RDV où il est le client
        $stmt = $pdo->prepare("
            SELECT r.*, u.nom, u.prenom, u.nom_entreprise, u.specialite, u.telephone
            FROM rendez_vous r
            JOIN utilisateurs u ON r.id_artisan = u.id
            WHERE r.id_client = :id
            ORDER BY
                CASE r.statut
                    WHEN 'en_attente' THEN 1
                    WHEN 'confirme' THEN 2
                    WHEN 'termine' THEN 3
                    WHEN 'annule' THEN 4
                END,
                r.date_rendez_vous ASC
        ");
    }
    $stmt->execute(['id' => $utilisateur_id]);
    $rendezVous = $stmt->fetchAll();
} catch (PDOException $e) {
    $rendezVous = [];
    $erreur = "Erreur lors de la récupération des rendez-vous.";
}

// Fonction pour afficher le badge de statut
function badgeStatut($statut) {
    $classes = [
        'en_attente' => 'badge-warning',
        'confirme' => 'badge-success',
        'annule' => 'badge-error',
        'termine' => 'badge-info'
    ];
    $labels = [
        'en_attente' => 'En attente',
        'confirme' => 'Confirmé',
        'annule' => 'Annulé',
        'termine' => 'Terminé'
    ];
    $classe = isset($classes[$statut]) ? $classes[$statut] : '';
    $label = isset($labels[$statut]) ? $labels[$statut] : $statut;
    return '<span class="badge ' . $classe . '">' . securiser($label) . '</span>';
}

// Génération du token CSRF pour les actions AJAX
$csrf_token = genererTokenCSRF();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes rendez-vous - ArtisanConnect</title>
    <link rel="stylesheet" href="assets/css/style.css">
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
        <h1 style="margin-bottom: 2rem;">Mes rendez-vous</h1>

        <?php if (isset($erreur)): ?>
            <div class="alert alert-error"><?= securiser($erreur) ?></div>
        <?php endif; ?>

        <!-- Message de notification pour les actions AJAX -->
        <div id="notification" class="alert" style="display: none;"></div>

        <?php if (empty($rendezVous)): ?>
            <div class="card" style="text-align: center;">
                <p style="color: var(--couleur-texte-clair);">Vous n'avez aucun rendez-vous pour le moment.</p>
                <?php if (!$est_artisan): ?>
                    <p style="margin-top: 1rem;">
                        <a href="artisans.php" class="btn btn-primary" style="width: auto;">Trouver un artisan</a>
                    </p>
                <?php endif; ?>
            </div>
        <?php else: ?>

            <!-- Compteurs -->
            <div class="grid" style="margin-bottom: 2rem;">
                <?php
                $compteurs = ['en_attente' => 0, 'confirme' => 0, 'termine' => 0, 'annule' => 0];
                foreach ($rendezVous as $rdv) {
                    if (isset($compteurs[$rdv['statut']])) {
                        $compteurs[$rdv['statut']]++;
                    }
                }
                ?>
                <div class="card stat-card" style="text-align: center;">
                    <h3 style="color: #FFC107;"><?= $compteurs['en_attente'] ?></h3>
                    <p>En attente</p>
                </div>
                <div class="card stat-card" style="text-align: center;">
                    <h3 style="color: var(--couleur-succes);"><?= $compteurs['confirme'] ?></h3>
                    <p>Confirmés</p>
                </div>
                <div class="card stat-card" style="text-align: center;">
                    <h3 style="color: var(--couleur-primaire);"><?= $compteurs['termine'] ?></h3>
                    <p>Terminés</p>
                </div>
            </div>

            <!-- Liste des rendez-vous -->
            <div class="rdv-liste">
                <?php foreach ($rendezVous as $rdv): ?>
                    <div class="card rdv-card" id="rdv-<?= $rdv['id'] ?>">
                        <div class="rdv-header">
                            <div>
                                <?php if ($est_artisan): ?>
                                    <h3><?= securiser($rdv['prenom']) ?> <?= securiser($rdv['nom']) ?></h3>
                                    <?php if (!empty($rdv['telephone'])): ?>
                                        <p style="color: var(--couleur-texte-clair);">📞 <?= securiser($rdv['telephone']) ?></p>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <h3><?= securiser($rdv['nom_entreprise'] ?: $rdv['prenom'] . ' ' . $rdv['nom']) ?></h3>
                                    <?php if (!empty($rdv['specialite'])): ?>
                                        <p style="color: var(--couleur-texte-clair);"><?= securiser($rdv['specialite']) ?></p>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?= badgeStatut($rdv['statut']) ?>
                            </div>
                        </div>

                        <div class="rdv-details">
                            <p>
                                <strong>📅 Date :</strong>
                                <?= date('d/m/Y', strtotime($rdv['date_rendez_vous'])) ?>
                                à <?= date('H:i', strtotime($rdv['date_rendez_vous'])) ?>
                            </p>
                            <p><strong>⏱️ Durée :</strong> <?= $rdv['duree_minutes'] ?> minutes</p>
                            <?php if (!empty($rdv['motif'])): ?>
                                <p><strong>📝 Motif :</strong> <?= securiser($rdv['motif']) ?></p>
                            <?php endif; ?>
                            <p style="color: var(--couleur-texte-clair); font-size: 0.9rem;">
                                Demande créée le <?= date('d/m/Y à H:i', strtotime($rdv['date_creation'])) ?>
                            </p>
                        </div>

                        <!-- Actions pour l'artisan si RDV en attente -->
                        <?php if ($est_artisan && $rdv['statut'] === 'en_attente'): ?>
                            <div class="rdv-actions">
                                <button class="btn btn-success" onclick="gererRdv(<?= $rdv['id'] ?>, 'accepter')">
                                    Accepter
                                </button>
                                <button class="btn btn-danger" onclick="gererRdv(<?= $rdv['id'] ?>, 'refuser')">
                                    Refuser
                                </button>
                            </div>
                        <?php endif; ?>

                        <!-- Action pour marquer comme terminé si confirmé et date passée -->
                        <?php if ($est_artisan && $rdv['statut'] === 'confirme' && strtotime($rdv['date_rendez_vous']) < time()): ?>
                            <div class="rdv-actions">
                                <button class="btn btn-primary" onclick="gererRdv(<?= $rdv['id'] ?>, 'terminer')">
                                    Marquer comme terminé
                                </button>
                            </div>
                        <?php endif; ?>

                        <!-- Lien vers la messagerie -->
                        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #eee;">
                            <?php if ($est_artisan): ?>
                                <a href="conversation.php?avec=<?= $rdv['id_client'] ?>">Envoyer un message</a>
                            <?php else: ?>
                                <a href="conversation.php?avec=<?= $rdv['id_artisan'] ?>">Envoyer un message</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; <?= date('Y') ?> ArtisanConnect - Tous droits réservés</p>
    </footer>

    <script>
        // Token CSRF pour les requêtes AJAX
        const csrfToken = '<?= $csrf_token ?>';

        // Fonction pour gérer les rendez-vous (accepter, refuser, terminer)
        function gererRdv(rdvId, action) {
            const confirmMessages = {
                'accepter': 'Voulez-vous accepter ce rendez-vous ?',
                'refuser': 'Voulez-vous refuser ce rendez-vous ?',
                'terminer': 'Voulez-vous marquer ce rendez-vous comme terminé ?'
            };

            if (!confirm(confirmMessages[action])) {
                return;
            }

            fetch('api/gerer-rdv.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    rdv_id: rdvId,
                    action: action,
                    csrf_token: csrfToken
                })
            })
            .then(response => response.json())
            .then(data => {
                const notification = document.getElementById('notification');

                if (data.success) {
                    notification.className = 'alert alert-success';
                    notification.textContent = data.message;
                    notification.style.display = 'block';

                    // Recharger la page après 1 seconde
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    notification.className = 'alert alert-error';
                    notification.textContent = data.message || 'Une erreur est survenue.';
                    notification.style.display = 'block';
                }

                // Scroll vers la notification
                notification.scrollIntoView({ behavior: 'smooth' });
            })
            .catch(error => {
                console.error('Erreur:', error);
                const notification = document.getElementById('notification');
                notification.className = 'alert alert-error';
                notification.textContent = 'Erreur de communication avec le serveur.';
                notification.style.display = 'block';
            });
        }
    </script>
</body>
</html>
