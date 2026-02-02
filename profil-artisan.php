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
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= securiser($artisan['nom_entreprise'] ?: $artisan['prenom'] . ' ' . $artisan['nom']) ?> - ArtisanConnect</title>
    <link rel="stylesheet" href="assets/css/style.css">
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
</body>
</html>
