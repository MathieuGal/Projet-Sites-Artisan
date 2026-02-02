<?php
/**
 * ================================================
 * PAGE PRISE DE RENDEZ-VOUS
 * ================================================
 * Formulaire permettant aux clients de demander un RDV avec un artisan
 */

require_once 'config/database.php';

// Vérifier que l'utilisateur est connecté et est un client
verifierConnexion();

if (!estClient()) {
    header("Location: dashboard.php");
    exit();
}

// Vérification de l'ID de l'artisan
if (!isset($_GET['artisan']) || !is_numeric($_GET['artisan'])) {
    header("Location: artisans.php");
    exit();
}

$artisan_id = (int) $_GET['artisan'];

// Récupération des informations de l'artisan
try {
    $stmt = $pdo->prepare("
        SELECT id, nom, prenom, nom_entreprise, specialite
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

$erreur = '';
$succes = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification du token CSRF
    if (!isset($_POST['csrf_token']) || !verifierTokenCSRF($_POST['csrf_token'])) {
        $erreur = "Erreur de sécurité. Veuillez réessayer.";
    } else {
        $date = isset($_POST['date']) ? trim($_POST['date']) : '';
        $heure = isset($_POST['heure']) ? trim($_POST['heure']) : '';
        $duree = isset($_POST['duree']) ? (int) $_POST['duree'] : 60;
        $motif = isset($_POST['motif']) ? trim($_POST['motif']) : '';

        // Validation
        if (empty($date) || empty($heure)) {
            $erreur = "Veuillez sélectionner une date et une heure.";
        } elseif (empty($motif)) {
            $erreur = "Veuillez indiquer le motif de votre demande.";
        } else {
            // Construction de la date complète
            $dateRdv = $date . ' ' . $heure . ':00';
            $dateRdvObj = DateTime::createFromFormat('Y-m-d H:i:s', $dateRdv);

            if (!$dateRdvObj) {
                $erreur = "Format de date invalide.";
            } elseif ($dateRdvObj <= new DateTime()) {
                $erreur = "La date du rendez-vous doit être dans le futur.";
            } else {
                // Vérification qu'il n'y a pas déjà un RDV en attente
                try {
                    $stmtCheck = $pdo->prepare("
                        SELECT COUNT(*) FROM rendez_vous
                        WHERE id_client = :id_client AND id_artisan = :id_artisan AND statut = 'en_attente'
                    ");
                    $stmtCheck->execute([
                        'id_client' => $_SESSION['utilisateur_id'],
                        'id_artisan' => $artisan_id
                    ]);

                    if ($stmtCheck->fetchColumn() > 0) {
                        $erreur = "Vous avez déjà une demande de rendez-vous en attente avec cet artisan.";
                    } else {
                        // Insertion du rendez-vous
                        $stmtInsert = $pdo->prepare("
                            INSERT INTO rendez_vous (id_client, id_artisan, date_rendez_vous, duree_minutes, motif, statut)
                            VALUES (:id_client, :id_artisan, :date_rdv, :duree, :motif, 'en_attente')
                        ");
                        $stmtInsert->execute([
                            'id_client' => $_SESSION['utilisateur_id'],
                            'id_artisan' => $artisan_id,
                            'date_rdv' => $dateRdv,
                            'duree' => $duree,
                            'motif' => $motif
                        ]);

                        $succes = "Votre demande de rendez-vous a été envoyée ! L'artisan va étudier votre demande.";
                    }
                } catch (PDOException $e) {
                    $erreur = "Erreur lors de la création du rendez-vous.";
                }
            }
        }
    }
}

// Génération du token CSRF
$csrf_token = genererTokenCSRF();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prendre rendez-vous - ArtisanConnect</title>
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
        <div class="form-container" style="max-width: 600px;">
            <h1>Prendre rendez-vous</h1>

            <!-- Informations sur l'artisan -->
            <div class="card" style="margin-bottom: 1.5rem; background: var(--couleur-fond);">
                <p><strong>Artisan :</strong> <?= securiser($artisan['nom_entreprise'] ?: $artisan['prenom'] . ' ' . $artisan['nom']) ?></p>
                <?php if (!empty($artisan['specialite'])): ?>
                    <p><strong>Spécialité :</strong> <?= securiser($artisan['specialite']) ?></p>
                <?php endif; ?>
            </div>

            <?php if (!empty($succes)): ?>
                <div class="alert alert-success">
                    <?= securiser($succes) ?>
                    <p style="margin-top: 1rem;">
                        <a href="mes-rendez-vous.php">Voir mes rendez-vous</a> |
                        <a href="artisans.php">Chercher un autre artisan</a>
                    </p>
                </div>
            <?php else: ?>

                <?php if (!empty($erreur)): ?>
                    <div class="alert alert-error"><?= securiser($erreur) ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                    <div class="form-group">
                        <label for="date" class="required">Date souhaitée</label>
                        <input type="date" id="date" name="date" required
                               min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                               value="<?= isset($_POST['date']) ? securiser($_POST['date']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="heure" class="required">Heure souhaitée</label>
                        <select id="heure" name="heure" required>
                            <option value="">Sélectionnez une heure</option>
                            <?php
                            $heureSelectionnee = isset($_POST['heure']) ? $_POST['heure'] : '';
                            for ($h = 8; $h <= 18; $h++):
                                for ($m = 0; $m < 60; $m += 30):
                                    $heureFormat = sprintf('%02d:%02d', $h, $m);
                            ?>
                                <option value="<?= $heureFormat ?>" <?= $heureSelectionnee === $heureFormat ? 'selected' : '' ?>>
                                    <?= $heureFormat ?>
                                </option>
                            <?php
                                endfor;
                            endfor;
                            ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="duree">Durée estimée</label>
                        <select id="duree" name="duree">
                            <option value="30" <?= (isset($_POST['duree']) && $_POST['duree'] == 30) ? 'selected' : '' ?>>30 minutes</option>
                            <option value="60" <?= (!isset($_POST['duree']) || $_POST['duree'] == 60) ? 'selected' : '' ?>>1 heure</option>
                            <option value="90" <?= (isset($_POST['duree']) && $_POST['duree'] == 90) ? 'selected' : '' ?>>1h30</option>
                            <option value="120" <?= (isset($_POST['duree']) && $_POST['duree'] == 120) ? 'selected' : '' ?>>2 heures</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="motif" class="required">Motif de la demande</label>
                        <textarea id="motif" name="motif" rows="4" required
                                  placeholder="Décrivez votre besoin (type de travaux, urgence, etc.)"><?= isset($_POST['motif']) ? securiser($_POST['motif']) : '' ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Envoyer la demande</button>
                </form>

                <p style="margin-top: 1.5rem; text-align: center;">
                    <a href="profil-artisan.php?id=<?= $artisan['id'] ?>">Retour au profil de l'artisan</a>
                </p>

            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>&copy; <?= date('Y') ?> ArtisanConnect - Tous droits réservés</p>
    </footer>
</body>
</html>
