<?php
/**
 * ================================================
 * PAGE DASHBOARD (TABLEAU DE BORD)
 * ================================================
 * Interface différente selon le type d'utilisateur (client ou artisan)
 */

require_once 'config/database.php';

// Vérifier que l'utilisateur est connecté
verifierConnexion();

// Récupération des informations complètes de l'utilisateur
try {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = :id");
    $stmt->execute(['id' => $_SESSION['utilisateur_id']]);
    $utilisateur = $stmt->fetch();

    if (!$utilisateur) {
        // L'utilisateur n'existe plus en base
        session_destroy();
        header("Location: connexion.php");
        exit();
    }
} catch (PDOException $e) {
    die("Erreur lors de la récupération des informations.");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon espace - ArtisanConnect</title>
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
        <!-- Message de bienvenue -->
        <div style="background: var(--couleur-primaire); color: white; padding: 2rem; border-radius: var(--border-radius); margin-bottom: 2rem;">
            <h1>Bienvenue, <?= securiser($utilisateur['prenom']) ?> <?= securiser($utilisateur['nom']) ?> !</h1>
            <p>
                <?php if (estArtisan()): ?>
                    Vous êtes connecté en tant qu'<strong>Artisan</strong>
                <?php else: ?>
                    Vous êtes connecté en tant que <strong>Client</strong>
                <?php endif; ?>
            </p>
        </div>

        <!-- ===============================================
             DASHBOARD POUR ARTISAN
             =============================================== -->
        <?php if (estArtisan()): ?>

            <div class="grid">
                <!-- Informations professionnelles -->
                <div class="card">
                    <h3>📋 Mes informations professionnelles</h3>
                    <p><strong>Entreprise :</strong> <?= securiser($utilisateur['nom_entreprise']) ?></p>
                    <p><strong>SIRET :</strong> <?= securiser($utilisateur['siret']) ?></p>
                    <p><strong>Spécialité :</strong> <?= securiser($utilisateur['specialite']) ?></p>
                    <?php if (!empty($utilisateur['ville'])): ?>
                        <p><strong>Ville :</strong> <?= securiser($utilisateur['ville']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Actions rapides artisan -->
                <div class="card">
                    <h3>🚀 Actions rapides</h3>
                    <p>
                        <a href="mes-rendez-vous.php" class="btn btn-primary" style="margin-bottom: 0.5rem;">Mes rendez-vous</a>
                        <a href="messagerie.php" class="btn btn-secondary">Messagerie</a>
                    </p>
                </div>
            </div>

            <?php
            // Statistiques pour l'artisan
            try {
                $stmtStats = $pdo->prepare("
                    SELECT
                        COUNT(CASE WHEN statut = 'en_attente' THEN 1 END) as en_attente,
                        COUNT(CASE WHEN statut = 'confirme' AND date_rendez_vous >= NOW() THEN 1 END) as a_venir,
                        COUNT(CASE WHEN statut = 'termine' THEN 1 END) as termines
                    FROM rendez_vous WHERE id_artisan = :id
                ");
                $stmtStats->execute(['id' => $_SESSION['utilisateur_id']]);
                $stats = $stmtStats->fetch();

                // Messages non lus
                $stmtMsg = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE id_destinataire = :id AND lu = FALSE");
                $stmtMsg->execute(['id' => $_SESSION['utilisateur_id']]);
                $messagesNonLus = $stmtMsg->fetchColumn();
            } catch (PDOException $e) {
                $stats = ['en_attente' => 0, 'a_venir' => 0, 'termines' => 0];
                $messagesNonLus = 0;
            }
            ?>

            <!-- Statistiques -->
            <div class="grid" style="margin-top: 2rem;">
                <div class="card stat-card" style="text-align: center;">
                    <h3 style="color: #FFC107;"><?= $stats['en_attente'] ?></h3>
                    <p>Demandes en attente</p>
                </div>
                <div class="card stat-card" style="text-align: center;">
                    <h3 style="color: var(--couleur-succes);"><?= $stats['a_venir'] ?></h3>
                    <p>RDV à venir</p>
                </div>
                <div class="card stat-card" style="text-align: center;">
                    <h3 style="color: var(--couleur-primaire);"><?= $stats['termines'] ?></h3>
                    <p>RDV terminés</p>
                </div>
                <div class="card stat-card" style="text-align: center;">
                    <h3 style="color: <?= $messagesNonLus > 0 ? 'var(--couleur-secondaire)' : 'var(--couleur-texte-clair)' ?>;"><?= $messagesNonLus ?></h3>
                    <p>Messages non lus</p>
                </div>
            </div>

            <!-- Prochains rendez-vous -->
            <?php
            try {
                $stmtRdv = $pdo->prepare("
                    SELECT r.*, u.nom, u.prenom, u.telephone
                    FROM rendez_vous r
                    JOIN utilisateurs u ON r.id_client = u.id
                    WHERE r.id_artisan = :id AND r.statut IN ('en_attente', 'confirme') AND r.date_rendez_vous >= NOW()
                    ORDER BY r.statut ASC, r.date_rendez_vous ASC
                    LIMIT 5
                ");
                $stmtRdv->execute(['id' => $_SESSION['utilisateur_id']]);
                $prochains = $stmtRdv->fetchAll();
            } catch (PDOException $e) {
                $prochains = [];
            }
            ?>

            <div class="card" style="margin-top: 2rem;">
                <h3>📅 Prochains rendez-vous</h3>
                <?php if (empty($prochains)): ?>
                    <p style="color: var(--couleur-texte-clair);">Aucun rendez-vous à venir pour le moment.</p>
                <?php else: ?>
                    <div class="rdv-liste-mini">
                        <?php foreach ($prochains as $rdv): ?>
                            <div class="rdv-mini-item">
                                <span class="badge <?= $rdv['statut'] === 'en_attente' ? 'badge-warning' : 'badge-success' ?>">
                                    <?= $rdv['statut'] === 'en_attente' ? 'En attente' : 'Confirmé' ?>
                                </span>
                                <strong><?= securiser($rdv['prenom']) ?> <?= securiser($rdv['nom']) ?></strong>
                                - <?= date('d/m/Y à H:i', strtotime($rdv['date_rendez_vous'])) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p style="margin-top: 1rem;"><a href="mes-rendez-vous.php">Voir tous mes rendez-vous</a></p>
                <?php endif; ?>
            </div>

            <!-- Description -->
            <div class="card" style="margin-top: 2rem;">
                <h3>📝 Ma présentation</h3>
                <?php if (!empty($utilisateur['description'])): ?>
                    <p><?= nl2br(securiser($utilisateur['description'])) ?></p>
                <?php else: ?>
                    <p style="color: var(--couleur-texte-clair);">
                        Vous n'avez pas encore ajouté de description.
                    </p>
                <?php endif; ?>
            </div>

        <!-- ===============================================
             DASHBOARD POUR CLIENT
             =============================================== -->
        <?php else: ?>

            <div class="grid">
                <!-- Mes informations -->
                <div class="card">
                    <h3>👤 Mes informations</h3>
                    <p><strong>Email :</strong> <?= securiser($utilisateur['email']) ?></p>
                    <p><strong>Téléphone :</strong> <?= !empty($utilisateur['telephone']) ? securiser($utilisateur['telephone']) : 'Non renseigné' ?></p>
                    <?php if (!empty($utilisateur['ville'])): ?>
                        <p><strong>Ville :</strong> <?= securiser($utilisateur['ville']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Actions rapides -->
                <div class="card">
                    <h3>🚀 Actions rapides</h3>
                    <p>
                        <a href="artisans.php" class="btn btn-primary" style="margin-bottom: 0.5rem;">Rechercher un artisan</a>
                        <a href="mes-rendez-vous.php" class="btn btn-secondary" style="margin-bottom: 0.5rem;">Mes rendez-vous</a>
                        <a href="messagerie.php" class="btn btn-secondary">Messagerie</a>
                    </p>
                </div>
            </div>

            <?php
            // Statistiques pour le client
            try {
                $stmtStats = $pdo->prepare("
                    SELECT
                        COUNT(CASE WHEN statut = 'en_attente' THEN 1 END) as en_attente,
                        COUNT(CASE WHEN statut = 'confirme' AND date_rendez_vous >= NOW() THEN 1 END) as a_venir
                    FROM rendez_vous WHERE id_client = :id
                ");
                $stmtStats->execute(['id' => $_SESSION['utilisateur_id']]);
                $statsClient = $stmtStats->fetch();

                // Messages non lus
                $stmtMsg = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE id_destinataire = :id AND lu = FALSE");
                $stmtMsg->execute(['id' => $_SESSION['utilisateur_id']]);
                $messagesNonLusClient = $stmtMsg->fetchColumn();
            } catch (PDOException $e) {
                $statsClient = ['en_attente' => 0, 'a_venir' => 0];
                $messagesNonLusClient = 0;
            }
            ?>

            <!-- Statistiques client -->
            <div class="grid" style="margin-top: 2rem;">
                <div class="card stat-card" style="text-align: center;">
                    <h3 style="color: #FFC107;"><?= $statsClient['en_attente'] ?></h3>
                    <p>Demandes en attente</p>
                </div>
                <div class="card stat-card" style="text-align: center;">
                    <h3 style="color: var(--couleur-succes);"><?= $statsClient['a_venir'] ?></h3>
                    <p>RDV confirmés</p>
                </div>
                <div class="card stat-card" style="text-align: center;">
                    <h3 style="color: <?= $messagesNonLusClient > 0 ? 'var(--couleur-secondaire)' : 'var(--couleur-texte-clair)' ?>;"><?= $messagesNonLusClient ?></h3>
                    <p>Messages non lus</p>
                </div>
            </div>

            <!-- Mes rendez-vous -->
            <?php
            try {
                $stmtRdvClient = $pdo->prepare("
                    SELECT r.*, u.nom, u.prenom, u.nom_entreprise, u.specialite
                    FROM rendez_vous r
                    JOIN utilisateurs u ON r.id_artisan = u.id
                    WHERE r.id_client = :id AND r.statut IN ('en_attente', 'confirme') AND r.date_rendez_vous >= NOW()
                    ORDER BY r.statut ASC, r.date_rendez_vous ASC
                    LIMIT 5
                ");
                $stmtRdvClient->execute(['id' => $_SESSION['utilisateur_id']]);
                $prochainsClient = $stmtRdvClient->fetchAll();
            } catch (PDOException $e) {
                $prochainsClient = [];
            }
            ?>

            <div class="card" style="margin-top: 2rem;">
                <h3>📅 Mes rendez-vous</h3>
                <?php if (empty($prochainsClient)): ?>
                    <p style="color: var(--couleur-texte-clair);">Vous n'avez aucun rendez-vous prévu.</p>
                    <p style="margin-top: 1rem;"><a href="artisans.php">Trouver un artisan</a></p>
                <?php else: ?>
                    <div class="rdv-liste-mini">
                        <?php foreach ($prochainsClient as $rdv): ?>
                            <div class="rdv-mini-item">
                                <span class="badge <?= $rdv['statut'] === 'en_attente' ? 'badge-warning' : 'badge-success' ?>">
                                    <?= $rdv['statut'] === 'en_attente' ? 'En attente' : 'Confirmé' ?>
                                </span>
                                <strong><?= securiser($rdv['nom_entreprise'] ?: $rdv['prenom'] . ' ' . $rdv['nom']) ?></strong>
                                (<?= securiser($rdv['specialite']) ?>)
                                - <?= date('d/m/Y à H:i', strtotime($rdv['date_rendez_vous'])) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p style="margin-top: 1rem;"><a href="mes-rendez-vous.php">Voir tous mes rendez-vous</a></p>
                <?php endif; ?>
            </div>

            <!-- Artisans recommandés -->
            <div class="card" style="margin-top: 2rem;">
                <h3>⭐ Artisans près de chez vous</h3>

                <?php
                // Récupération d'artisans (exemple)
                try {
                    $stmt = $pdo->prepare("
                        SELECT id, nom, prenom, nom_entreprise, specialite, ville
                        FROM utilisateurs
                        WHERE type_compte = 'artisan'
                        AND compte_actif = 1
                        LIMIT 3
                    ");
                    $stmt->execute();
                    $artisans = $stmt->fetchAll();
                } catch (PDOException $e) {
                    $artisans = [];
                }
                ?>

                <?php if (!empty($artisans)): ?>
                    <div class="grid" style="margin-top: 1rem;">
                        <?php foreach ($artisans as $artisan): ?>
                            <div class="card">
                                <h4><?= securiser($artisan['nom_entreprise']) ?></h4>
                                <p><strong><?= securiser($artisan['prenom']) ?> <?= securiser($artisan['nom']) ?></strong></p>
                                <p><?= securiser($artisan['specialite']) ?></p>
                                <?php if (!empty($artisan['ville'])): ?>
                                    <p style="color: var(--couleur-texte-clair);">📍 <?= securiser($artisan['ville']) ?></p>
                                <?php endif; ?>
                                <a href="profil-artisan.php?id=<?= $artisan['id'] ?>" class="btn btn-primary" style="margin-top: 1rem;">Voir le profil</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color: var(--couleur-texte-clair);">
                        Aucun artisan disponible pour le moment.
                    </p>
                <?php endif; ?>
            </div>

        <?php endif; ?>

        <!-- Informations du compte -->
        <div class="card" style="margin-top: 2rem; background: var(--couleur-fond); border: 1px solid #DDDDDD;">
            <h3>⚙️ Mon compte</h3>
            <p><strong>Inscrit depuis :</strong> <?= date('d/m/Y', strtotime($utilisateur['date_inscription'])) ?></p>
            <?php if ($utilisateur['derniere_connexion']): ?>
                <p><strong>Dernière connexion :</strong> <?= date('d/m/Y à H:i', strtotime($utilisateur['derniere_connexion'])) ?></p>
            <?php endif; ?>
            <p style="margin-top: 1rem;">
                <a href="profil-modifier.php">Modifier mes informations</a> |
                <a href="deconnexion.php" style="color: var(--couleur-erreur);">Se déconnecter</a>
            </p>
        </div>

    </div>

    <footer>
        <p>&copy; <?= date('Y') ?> ArtisanConnect - Tous droits réservés</p>
    </footer>
</body>
</html>
