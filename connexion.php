<?php
/**
 * ================================================
 * PAGE DE CONNEXION
 * ================================================
 * Permet aux utilisateurs de se connecter à leur compte
 */

// Inclusion du fichier de configuration
require_once 'config/database.php';

// Si l'utilisateur est déjà connecté, on le redirige
if (estConnecte()) {
    header("Location: dashboard.php");
    exit();
}

// Variables pour les messages
$erreur = "";

// ================================================
// TRAITEMENT DU FORMULAIRE DE CONNEXION
// ================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérification du jeton CSRF
    if (!isset($_POST['csrf_token']) || !verifierTokenCSRF($_POST['csrf_token'])) {
        $erreur = "Erreur de sécurité. Veuillez réessayer.";
    } else {

        // Récupération des données du formulaire
        $email = trim($_POST['email'] ?? '');
        $mot_de_passe = $_POST['mot_de_passe'] ?? '';

        // ================================================
        // VALIDATION DES DONNÉES
        // ================================================
        if (empty($email) || empty($mot_de_passe)) {
            $erreur = "Veuillez remplir tous les champs.";
        } else {

            try {
                // ================================================
                // RECHERCHE DE L'UTILISATEUR EN BASE DE DONNÉES
                // ================================================
                // Requête préparée pour éviter les injections SQL
                $stmt = $pdo->prepare("
                    SELECT id, email, mot_de_passe, nom, prenom, type_compte, compte_actif, is_admin
                    FROM utilisateurs
                    WHERE email = :email
                ");
                $stmt->execute(['email' => $email]);
                $utilisateur = $stmt->fetch();

                // ================================================
                // VÉRIFICATION DES IDENTIFIANTS
                // ================================================
                if (!$utilisateur) {
                    // L'utilisateur n'existe pas
                    $erreur = "Email ou mot de passe incorrect.";
                } elseif (!$utilisateur['compte_actif']) {
                    // Le compte est désactivé
                    $erreur = "Votre compte a été désactivé. Contactez l'administrateur.";
                } elseif (!password_verify($mot_de_passe, $utilisateur['mot_de_passe'])) {
                    // Le mot de passe est incorrect
                    // password_verify() compare le mot de passe en clair avec le hash
                    $erreur = "Email ou mot de passe incorrect.";
                } else {
                    // ================================================
                    // CONNEXION RÉUSSIE
                    // ================================================

                    // Régénération de l'ID de session (sécurité contre le vol de session)
                    session_regenerate_id(true);

                    // Stockage des informations dans la session
                    $_SESSION['utilisateur_id'] = $utilisateur['id'];
                    $_SESSION['email'] = $utilisateur['email'];
                    $_SESSION['nom'] = $utilisateur['nom'];
                    $_SESSION['prenom'] = $utilisateur['prenom'];
                    $_SESSION['type_compte'] = $utilisateur['type_compte'];
                    $_SESSION['is_admin'] = (bool) $utilisateur['is_admin'];

                    // Mise à jour de la date de dernière connexion
                    $stmt = $pdo->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = :id");
                    $stmt->execute(['id' => $utilisateur['id']]);

                    // Redirection : admin vers l'espace admin, sinon dashboard
                    if ($utilisateur['is_admin']) {
                        header("Location: admin/index.php");
                    } else {
                        header("Location: dashboard.php");
                    }
                    exit();
                }

            } catch (PDOException $e) {
                $erreur = "Erreur lors de la connexion. Veuillez réessayer.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Site Artisans</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">ArtisanConnect</a>
            <ul class="nav-links">
                <li><a href="index.php">Accueil</a></li>
                <li><a href="connexion.php">Connexion</a></li>
                <li><a href="inscription.php">Inscription</a></li>
            </ul>
        </nav>
    </header>

    <div class="form-container">
        <h1>Connexion</h1>

        <!-- Affichage du message d'erreur -->
        <?php if (!empty($erreur)): ?>
            <div class="alert alert-error">
                <?= securiser($erreur) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <!-- Jeton CSRF -->
            <input type="hidden" name="csrf_token" value="<?= genererTokenCSRF() ?>">

            <!-- Email -->
            <div class="form-group">
                <label for="email" class="required">Email</label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    value="<?= isset($_POST['email']) ? securiser($_POST['email']) : '' ?>"
                    required
                    autofocus
                >
            </div>

            <!-- Mot de passe -->
            <div class="form-group">
                <label for="mot_de_passe" class="required">Mot de passe</label>
                <input
                    type="password"
                    name="mot_de_passe"
                    id="mot_de_passe"
                    required
                >
            </div>

            <!-- Bouton de soumission -->
            <button type="submit" class="btn btn-primary">Se connecter</button>
        </form>

        <!-- Liens utiles -->
        <p style="text-align: center; margin-top: 1.5rem;">
            Pas encore de compte ? <a href="inscription.php">S'inscrire</a>
        </p>

        <!-- Comptes de test (à supprimer en production) -->
        <div class="alert alert-info" style="margin-top: 2rem;">
            <strong>Comptes de test :</strong><br>
            <strong>Client :</strong> client@test.fr / Client123!<br>
            <strong>Artisan :</strong> artisan@test.fr / Artisan123!
        </div>
    </div>
</body>
</html>
