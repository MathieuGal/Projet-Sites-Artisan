<?php
/**
 * ================================================
 * PAGE LISTE DES ARTISANS
 * ================================================
 * Permet aux clients de rechercher et parcourir les artisans
 */

require_once 'config/database.php';

// Récupération des filtres de recherche
$recherche = isset($_GET['recherche']) ? trim($_GET['recherche']) : '';
$specialite = isset($_GET['specialite']) ? trim($_GET['specialite']) : '';
$ville = isset($_GET['ville']) ? trim($_GET['ville']) : '';

// Construction de la requête avec filtres (+ note moyenne)
$sql = "SELECT u.id, u.nom, u.prenom, u.nom_entreprise, u.specialite, u.description, u.ville, u.code_postal,
               ROUND(AVG(a.note), 1) as note_moyenne, COUNT(a.id) as nb_avis
        FROM utilisateurs u
        LEFT JOIN avis a ON a.id_artisan = u.id
        WHERE u.type_compte = 'artisan' AND u.compte_actif = 1";
$params = [];

if (!empty($recherche)) {
    $sql .= " AND (nom LIKE :recherche OR prenom LIKE :recherche OR nom_entreprise LIKE :recherche OR specialite LIKE :recherche)";
    $params['recherche'] = '%' . $recherche . '%';
}

if (!empty($specialite)) {
    $sql .= " AND specialite = :specialite";
    $params['specialite'] = $specialite;
}

if (!empty($ville)) {
    $sql .= " AND ville LIKE :ville";
    $params['ville'] = '%' . $ville . '%';
}

$sql .= " GROUP BY u.id ORDER BY note_moyenne DESC, u.nom_entreprise ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $artisans = $stmt->fetchAll();
} catch (PDOException $e) {
    $artisans = [];
    $erreur = "Erreur lors de la recherche des artisans.";
}

// Récupération des spécialités pour le filtre
try {
    $stmtSpec = $pdo->query("SELECT DISTINCT specialite FROM utilisateurs WHERE type_compte = 'artisan' AND specialite IS NOT NULL ORDER BY specialite");
    $specialites = $stmtSpec->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $specialites = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trouver un artisan - ArtisanConnect</title>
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
        <h1 style="margin-bottom: 2rem;">Trouver un artisan</h1>

        <!-- Formulaire de recherche -->
        <div class="card" style="margin-bottom: 2rem;">
            <form method="GET" action="artisans.php" class="search-form">
                <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; align-items: end;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="recherche">Recherche</label>
                        <input type="text" id="recherche" name="recherche" placeholder="Nom, entreprise..." value="<?= securiser($recherche) ?>">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="specialite">Spécialité</label>
                        <select id="specialite" name="specialite">
                            <option value="">Toutes les spécialités</option>
                            <?php foreach ($specialites as $spec): ?>
                                <option value="<?= securiser($spec) ?>" <?= $specialite === $spec ? 'selected' : '' ?>>
                                    <?= securiser($spec) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="ville">Ville</label>
                        <input type="text" id="ville" name="ville" placeholder="Ville..." value="<?= securiser($ville) ?>">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary">Rechercher</button>
                    </div>
                </div>
            </form>
        </div>

        <?php if (isset($erreur)): ?>
            <div class="alert alert-error"><?= securiser($erreur) ?></div>
        <?php endif; ?>

        <!-- Résultats -->
        <p style="margin-bottom: 1rem; color: var(--couleur-texte-clair);">
            <?= count($artisans) ?> artisan(s) trouvé(s)
        </p>

        <?php if (!empty($artisans)): ?>
            <div class="grid">
                <?php foreach ($artisans as $artisan): ?>
                    <div class="card artisan-card">
                        <h3><?= securiser($artisan['nom_entreprise'] ?: $artisan['prenom'] . ' ' . $artisan['nom']) ?></h3>
                        <p><strong><?= securiser($artisan['prenom']) ?> <?= securiser($artisan['nom']) ?></strong></p>

                        <?php if (!empty($artisan['specialite'])): ?>
                            <p class="specialite-badge"><?= securiser($artisan['specialite']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($artisan['description'])): ?>
                            <p style="color: var(--couleur-texte-clair); margin: 1rem 0;">
                                <?= securiser(substr($artisan['description'], 0, 150)) ?><?= strlen($artisan['description']) > 150 ? '...' : '' ?>
                            </p>
                        <?php endif; ?>

                        <?php if ($artisan['nb_avis'] > 0): ?>
                            <p style="margin: 0.5rem 0;">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span style="color: <?= $i <= round($artisan['note_moyenne']) ? '#FFC107' : '#DDD' ?>;">&#9733;</span>
                                <?php endfor; ?>
                                <small style="color: var(--couleur-texte-clair);">
                                    <?= $artisan['note_moyenne'] ?>/5 (<?= $artisan['nb_avis'] ?> avis)
                                </small>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($artisan['ville'])): ?>
                            <p style="color: var(--couleur-texte-clair);">
                                📍 <?= securiser($artisan['ville']) ?> <?= !empty($artisan['code_postal']) ? '(' . securiser($artisan['code_postal']) . ')' : '' ?>
                            </p>
                        <?php endif; ?>

                        <a href="profil-artisan.php?id=<?= $artisan['id'] ?>" class="btn btn-primary" style="margin-top: 1rem;">
                            Voir le profil
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card" style="text-align: center;">
                <p style="color: var(--couleur-texte-clair);">Aucun artisan trouvé avec ces critères.</p>
                <p style="margin-top: 1rem;">
                    <a href="artisans.php">Voir tous les artisans</a>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; <?= date('Y') ?> ArtisanConnect - Tous droits réservés</p>
    </footer>
</body>
</html>
