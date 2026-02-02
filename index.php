<?php
/**
 * ================================================
 * PAGE D'ACCUEIL
 * ================================================
 * Page principale du site présentant les services
 */

require_once 'config/database.php';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ArtisanConnect - Trouvez votre artisan</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">ArtisanConnect</a>
            <ul class="nav-links">
                <li><a href="index.php">Accueil</a></li>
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

    <!-- Section Hero (bannière principale) -->
    <section style="background: linear-gradient(135deg, #0066CC 0%, #0052A3 100%); color: white; padding: 4rem 2rem; text-align: center;">
        <div class="container">
            <h1 style="font-size: 2.5rem; margin-bottom: 1rem;">
                Trouvez l'artisan qu'il vous faut
            </h1>
            <p style="font-size: 1.2rem; margin-bottom: 2rem; opacity: 0.9;">
                Mettez-vous en relation avec des artisans qualifiés près de chez vous
            </p>
            <?php if (!estConnecte()): ?>
                <a href="inscription.php" class="btn btn-secondary" style="display: inline-block;">
                    Créer un compte gratuitement
                </a>
            <?php else: ?>
                <a href="dashboard.php" class="btn btn-secondary" style="display: inline-block;">
                    Accéder à mon espace
                </a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Section avantages -->
    <div class="container" style="margin-top: 4rem;">
        <h2 style="text-align: center; color: var(--couleur-primaire); margin-bottom: 3rem;">
            Pourquoi utiliser ArtisanConnect ?
        </h2>

        <div class="grid">
            <div class="card">
                <h3>🔍 Trouvez facilement</h3>
                <p>Recherchez des artisans par spécialité et localisation</p>
            </div>

            <div class="card">
                <h3>📅 Prenez rendez-vous</h3>
                <p>Réservez directement en ligne avec l'artisan de votre choix</p>
            </div>

            <div class="card">
                <h3>⭐ Consultez les avis</h3>
                <p>Lisez les retours d'expérience d'autres clients</p>
            </div>

            <div class="card">
                <h3>💼 Pour les artisans</h3>
                <p>Développez votre activité et gérez vos rendez-vous facilement</p>
            </div>
        </div>
    </div>

    <!-- Section catégories de services -->
    <div class="container" style="margin-top: 4rem;">
        <h2 style="text-align: center; color: var(--couleur-primaire); margin-bottom: 3rem;">
            Nos catégories de services
        </h2>

        <?php
        try {
            // Récupération des catégories depuis la base de données
            $stmt = $pdo->query("SELECT * FROM categories_services ORDER BY nom_categorie");
            $categories = $stmt->fetchAll();
        } catch (PDOException $e) {
            $categories = [];
        }
        ?>

        <div class="grid">
            <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $categorie): ?>
                    <div class="card">
                        <h3><?= securiser($categorie['nom_categorie']) ?></h3>
                        <p><?= securiser($categorie['description']) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; color: var(--couleur-texte-clair);">
                    Aucune catégorie disponible pour le moment.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Section call-to-action -->
    <?php if (!estConnecte()): ?>
    <div class="container" style="margin-top: 4rem; margin-bottom: 4rem;">
        <div class="card" style="background: var(--couleur-primaire); color: white; text-align: center; padding: 3rem;">
            <h2 style="color: white; margin-bottom: 1rem;">Prêt à commencer ?</h2>
            <p style="margin-bottom: 2rem; font-size: 1.1rem;">
                Inscrivez-vous gratuitement en tant que client ou artisan
            </p>
            <a href="inscription.php" class="btn btn-secondary">
                Créer mon compte
            </a>
        </div>
    </div>
    <?php endif; ?>

    <footer>
        <p>&copy; <?= date('Y') ?> ArtisanConnect - Tous droits réservés</p>
        <p>Projet réalisé dans le cadre du BTS SIO</p>
    </footer>
</body>
</html>
