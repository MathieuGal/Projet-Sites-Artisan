<?php
/**
 * ================================================
 * PAGE MODIFICATION DU PROFIL
 * ================================================
 * Permet à l'utilisateur de modifier ses informations personnelles
 */

require_once 'config/database.php';

verifierConnexion();

$utilisateur_id = $_SESSION['utilisateur_id'];
$erreur = '';
$succes = '';

// Récupération des informations actuelles
try {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = :id");
    $stmt->execute(['id' => $utilisateur_id]);
    $utilisateur = $stmt->fetch();
} catch (PDOException $e) {
    die("Erreur lors de la récupération du profil.");
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifierTokenCSRF($_POST['csrf_token'])) {
        $erreur = "Erreur de sécurité. Veuillez réessayer.";
    } else {
        $nom       = trim($_POST['nom'] ?? '');
        $prenom    = trim($_POST['prenom'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $adresse   = trim($_POST['adresse'] ?? '');
        $code_postal = trim($_POST['code_postal'] ?? '');
        $ville     = trim($_POST['ville'] ?? '');

        // Champs spécifiques artisan
        $nom_entreprise = trim($_POST['nom_entreprise'] ?? '');
        $specialite     = trim($_POST['specialite'] ?? '');
        $description    = trim($_POST['description'] ?? '');

        // Changement de mot de passe
        $mdp_actuel    = $_POST['mdp_actuel'] ?? '';
        $nouveau_mdp   = $_POST['nouveau_mdp'] ?? '';
        $confirm_mdp   = $_POST['confirm_mdp'] ?? '';

        if (empty($nom) || empty($prenom)) {
            $erreur = "Le nom et le prénom sont obligatoires.";
        } else {
            try {
                if (estArtisan()) {
                    $stmt = $pdo->prepare("
                        UPDATE utilisateurs SET
                            nom = :nom, prenom = :prenom, telephone = :telephone,
                            adresse = :adresse, code_postal = :code_postal, ville = :ville,
                            nom_entreprise = :nom_entreprise, specialite = :specialite,
                            description = :description
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        'nom' => $nom, 'prenom' => $prenom, 'telephone' => $telephone,
                        'adresse' => $adresse, 'code_postal' => $code_postal, 'ville' => $ville,
                        'nom_entreprise' => $nom_entreprise ?: null,
                        'specialite' => $specialite ?: null,
                        'description' => $description ?: null,
                        'id' => $utilisateur_id
                    ]);
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE utilisateurs SET
                            nom = :nom, prenom = :prenom, telephone = :telephone,
                            adresse = :adresse, code_postal = :code_postal, ville = :ville
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        'nom' => $nom, 'prenom' => $prenom, 'telephone' => $telephone,
                        'adresse' => $adresse, 'code_postal' => $code_postal, 'ville' => $ville,
                        'id' => $utilisateur_id
                    ]);
                }

                // Mise à jour du mot de passe si demandé
                if (!empty($mdp_actuel)) {
                    if (!password_verify($mdp_actuel, $utilisateur['mot_de_passe'])) {
                        $erreur = "Mot de passe actuel incorrect.";
                    } elseif (strlen($nouveau_mdp) < 8) {
                        $erreur = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
                    } elseif ($nouveau_mdp !== $confirm_mdp) {
                        $erreur = "Les nouveaux mots de passe ne correspondent pas.";
                    } else {
                        $hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
                        $stmtMdp = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = :mdp WHERE id = :id");
                        $stmtMdp->execute(['mdp' => $hash, 'id' => $utilisateur_id]);
                    }
                }

                if (empty($erreur)) {
                    // Mise à jour de la session
                    $_SESSION['nom'] = $nom;
                    $_SESSION['prenom'] = $prenom;

                    // Rechargement des données
                    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = :id");
                    $stmt->execute(['id' => $utilisateur_id]);
                    $utilisateur = $stmt->fetch();

                    $succes = "Votre profil a été mis à jour avec succès.";
                }
            } catch (PDOException $e) {
                $erreur = "Erreur lors de la mise à jour du profil.";
            }
        }
    }
}

$csrf_token = genererTokenCSRF();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier mon profil - ArtisanConnect</title>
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
        <div class="form-container" style="max-width: 650px;">
            <h1>Modifier mon profil</h1>

            <?php if (!empty($succes)): ?>
                <div class="alert alert-success"><?= securiser($succes) ?></div>
            <?php endif; ?>

            <?php if (!empty($erreur)): ?>
                <div class="alert alert-error"><?= securiser($erreur) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                <h3 style="color: var(--couleur-primaire); margin-bottom: 1rem; margin-top: 1rem;">
                    Informations personnelles
                </h3>

                <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="prenom" class="required">Prénom</label>
                        <input type="text" id="prenom" name="prenom" required
                               value="<?= securiser($utilisateur['prenom']) ?>">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="nom" class="required">Nom</label>
                        <input type="text" id="nom" name="nom" required
                               value="<?= securiser($utilisateur['nom']) ?>">
                    </div>
                </div>

                <div class="form-group" style="margin-top: 1rem;">
                    <label for="telephone">Téléphone</label>
                    <input type="tel" id="telephone" name="telephone" placeholder="0612345678"
                           value="<?= securiser($utilisateur['telephone'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="adresse">Adresse</label>
                    <input type="text" id="adresse" name="adresse" placeholder="123 rue de la Paix"
                           value="<?= securiser($utilisateur['adresse'] ?? '') ?>">
                </div>

                <div class="grid" style="grid-template-columns: 1fr 2fr; gap: 1rem;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="code_postal">Code postal</label>
                        <input type="text" id="code_postal" name="code_postal" placeholder="75000"
                               value="<?= securiser($utilisateur['code_postal'] ?? '') ?>">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="ville">Ville</label>
                        <input type="text" id="ville" name="ville" placeholder="Paris"
                               value="<?= securiser($utilisateur['ville'] ?? '') ?>">
                    </div>
                </div>

                <?php if (estArtisan()): ?>
                    <h3 style="color: var(--couleur-primaire); margin-bottom: 1rem; margin-top: 2rem;">
                        Informations professionnelles
                    </h3>

                    <div class="form-group">
                        <label for="nom_entreprise">Nom de l'entreprise</label>
                        <input type="text" id="nom_entreprise" name="nom_entreprise"
                               value="<?= securiser($utilisateur['nom_entreprise'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="specialite">Spécialité</label>
                        <input type="text" id="specialite" name="specialite"
                               placeholder="Ex: Plomberie, Électricité..."
                               value="<?= securiser($utilisateur['specialite'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label for="description">Présentation</label>
                        <textarea id="description" name="description" rows="4"
                                  placeholder="Décrivez votre activité, votre expérience..."><?= securiser($utilisateur['description'] ?? '') ?></textarea>
                    </div>
                <?php endif; ?>

                <hr style="margin: 2rem 0; border-color: #eee;">

                <h3 style="color: var(--couleur-primaire); margin-bottom: 1rem;">
                    Changer le mot de passe
                    <small style="font-weight: normal; font-size: 0.85rem; color: var(--couleur-texte-clair);">
                        (optionnel)
                    </small>
                </h3>

                <div class="form-group">
                    <label for="mdp_actuel">Mot de passe actuel</label>
                    <input type="password" id="mdp_actuel" name="mdp_actuel"
                           placeholder="Laissez vide pour ne pas changer">
                </div>

                <div class="form-group">
                    <label for="nouveau_mdp">Nouveau mot de passe</label>
                    <input type="password" id="nouveau_mdp" name="nouveau_mdp"
                           placeholder="Minimum 8 caractères">
                </div>

                <div class="form-group">
                    <label for="confirm_mdp">Confirmer le nouveau mot de passe</label>
                    <input type="password" id="confirm_mdp" name="confirm_mdp">
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        Enregistrer les modifications
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary" style="flex: 0 0 auto;">
                        Annuler
                    </a>
                </div>
            </form>
        </div>
    </div>

    <footer>
        <p>&copy; <?= date('Y') ?> ArtisanConnect - Tous droits réservés</p>
    </footer>
</body>
</html>
