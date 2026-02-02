<?php
/**
 * ================================================
 * PAGE D'INSCRIPTION
 * ================================================
 * Permet aux utilisateurs de créer un compte (Client ou Artisan)
 */

// Inclusion du fichier de configuration (connexion BDD + fonctions)
require_once 'config/database.php';

// Si l'utilisateur est déjà connecté, on le redirige vers le dashboard
if (estConnecte()) {
    header("Location: dashboard.php");
    exit();
}

// Variables pour stocker les messages et erreurs
$erreurs = [];
$succes = "";

// ================================================
// TRAITEMENT DU FORMULAIRE (quand il est soumis)
// ================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérification du jeton CSRF (protection contre les attaques CSRF)
    if (!isset($_POST['csrf_token']) || !verifierTokenCSRF($_POST['csrf_token'])) {
        $erreurs[] = "Erreur de sécurité. Veuillez réessayer.";
    } else {

        // ================================================
        // 1. RÉCUPÉRATION ET NETTOYAGE DES DONNÉES
        // ================================================
        // trim() enlève les espaces en début/fin
        $email = trim($_POST['email'] ?? '');
        $mot_de_passe = $_POST['mot_de_passe'] ?? '';
        $confirmer_mdp = $_POST['confirmer_mdp'] ?? '';
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $type_compte = $_POST['type_compte'] ?? 'client';

        // Champs spécifiques aux artisans
        $nom_entreprise = trim($_POST['nom_entreprise'] ?? '');
        $siret = trim($_POST['siret'] ?? '');
        $specialite = trim($_POST['specialite'] ?? '');
        $description = trim($_POST['description'] ?? '');

        // Adresse
        $adresse = trim($_POST['adresse'] ?? '');
        $code_postal = trim($_POST['code_postal'] ?? '');
        $ville = trim($_POST['ville'] ?? '');

        // ================================================
        // 2. VALIDATION DES DONNÉES
        // ================================================

        // Validation de l'email
        if (empty($email)) {
            $erreurs[] = "L'email est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = "L'email n'est pas valide.";
        }

        // Validation du mot de passe
        if (empty($mot_de_passe)) {
            $erreurs[] = "Le mot de passe est obligatoire.";
        } elseif (strlen($mot_de_passe) < 8) {
            $erreurs[] = "Le mot de passe doit contenir au moins 8 caractères.";
        } elseif (!preg_match('/[A-Z]/', $mot_de_passe)) {
            $erreurs[] = "Le mot de passe doit contenir au moins une majuscule.";
        } elseif (!preg_match('/[0-9]/', $mot_de_passe)) {
            $erreurs[] = "Le mot de passe doit contenir au moins un chiffre.";
        }

        // Vérification de la confirmation du mot de passe
        if ($mot_de_passe !== $confirmer_mdp) {
            $erreurs[] = "Les mots de passe ne correspondent pas.";
        }

        // Validation du nom et prénom
        if (empty($nom)) {
            $erreurs[] = "Le nom est obligatoire.";
        }
        if (empty($prenom)) {
            $erreurs[] = "Le prénom est obligatoire.";
        }

        // Validation du type de compte
        if (!in_array($type_compte, ['client', 'artisan'])) {
            $erreurs[] = "Type de compte invalide.";
        }

        // Validations spécifiques pour les artisans
        if ($type_compte === 'artisan') {
            if (empty($nom_entreprise)) {
                $erreurs[] = "Le nom de l'entreprise est obligatoire pour les artisans.";
            }
            if (empty($siret)) {
                $erreurs[] = "Le numéro SIRET est obligatoire pour les artisans.";
            } elseif (!preg_match('/^\d{14}$/', $siret)) {
                $erreurs[] = "Le SIRET doit contenir exactement 14 chiffres.";
            }
            if (empty($specialite)) {
                $erreurs[] = "La spécialité est obligatoire pour les artisans.";
            }
        }

        // ================================================
        // 3. VÉRIFICATION SI L'EMAIL EXISTE DÉJÀ
        // ================================================
        if (empty($erreurs)) {
            try {
                // Requête préparée pour éviter les injections SQL
                $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = :email");
                $stmt->execute(['email' => $email]);

                if ($stmt->fetch()) {
                    $erreurs[] = "Cette adresse email est déjà utilisée.";
                }
            } catch (PDOException $e) {
                $erreurs[] = "Erreur lors de la vérification de l'email.";
            }
        }

        // ================================================
        // 4. INSERTION EN BASE DE DONNÉES
        // ================================================
        if (empty($erreurs)) {
            try {
                // Hashage sécurisé du mot de passe (bcrypt)
                // IMPORTANT : Ne JAMAIS stocker un mot de passe en clair !
                $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);

                // Préparation de la requête SQL avec des paramètres nommés
                $sql = "INSERT INTO utilisateurs (
                    email, mot_de_passe, nom, prenom, telephone, type_compte,
                    nom_entreprise, siret, specialite, description,
                    adresse, code_postal, ville
                ) VALUES (
                    :email, :mot_de_passe, :nom, :prenom, :telephone, :type_compte,
                    :nom_entreprise, :siret, :specialite, :description,
                    :adresse, :code_postal, :ville
                )";

                $stmt = $pdo->prepare($sql);

                // Exécution avec les valeurs (protection contre les injections SQL)
                $stmt->execute([
                    'email' => $email,
                    'mot_de_passe' => $mot_de_passe_hash,
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'telephone' => $telephone ?: null,
                    'type_compte' => $type_compte,
                    'nom_entreprise' => $nom_entreprise ?: null,
                    'siret' => $siret ?: null,
                    'specialite' => $specialite ?: null,
                    'description' => $description ?: null,
                    'adresse' => $adresse ?: null,
                    'code_postal' => $code_postal ?: null,
                    'ville' => $ville ?: null
                ]);

                // Inscription réussie
                $succes = "Inscription réussie ! Vous pouvez maintenant vous connecter.";

                // Redirection vers la page de connexion après 2 secondes
                header("refresh:2;url=connexion.php");

            } catch (PDOException $e) {
                $erreurs[] = "Erreur lors de l'inscription. Veuillez réessayer.";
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
    <title>Inscription - Site Artisans</title>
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
        <h1>Créer un compte</h1>

        <!-- Affichage des messages d'erreur -->
        <?php if (!empty($erreurs)): ?>
            <div class="alert alert-error">
                <ul style="margin-left: 20px;">
                    <?php foreach ($erreurs as $erreur): ?>
                        <li><?= securiser($erreur) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Affichage du message de succès -->
        <?php if (!empty($succes)): ?>
            <div class="alert alert-success">
                <?= securiser($succes) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="formulaire-inscription">
            <!-- Jeton CSRF (protection contre les attaques CSRF) -->
            <input type="hidden" name="csrf_token" value="<?= genererTokenCSRF() ?>">

            <!-- Type de compte -->
            <div class="form-group">
                <label for="type_compte" class="required">Type de compte</label>
                <select name="type_compte" id="type_compte" required>
                    <option value="client" <?= (isset($_POST['type_compte']) && $_POST['type_compte'] === 'client') ? 'selected' : '' ?>>
                        Client
                    </option>
                    <option value="artisan" <?= (isset($_POST['type_compte']) && $_POST['type_compte'] === 'artisan') ? 'selected' : '' ?>>
                        Artisan
                    </option>
                </select>
            </div>

            <!-- Email -->
            <div class="form-group">
                <label for="email" class="required">Email</label>
                <input type="email" name="email" id="email" value="<?= isset($_POST['email']) ? securiser($_POST['email']) : '' ?>" required>
            </div>

            <!-- Mot de passe -->
            <div class="form-group">
                <label for="mot_de_passe" class="required">Mot de passe (min. 8 caractères, 1 majuscule, 1 chiffre)</label>
                <input type="password" name="mot_de_passe" id="mot_de_passe" required>
            </div>

            <!-- Confirmer mot de passe -->
            <div class="form-group">
                <label for="confirmer_mdp" class="required">Confirmer le mot de passe</label>
                <input type="password" name="confirmer_mdp" id="confirmer_mdp" required>
            </div>

            <!-- Nom -->
            <div class="form-group">
                <label for="nom" class="required">Nom</label>
                <input type="text" name="nom" id="nom" value="<?= isset($_POST['nom']) ? securiser($_POST['nom']) : '' ?>" required>
            </div>

            <!-- Prénom -->
            <div class="form-group">
                <label for="prenom" class="required">Prénom</label>
                <input type="text" name="prenom" id="prenom" value="<?= isset($_POST['prenom']) ? securiser($_POST['prenom']) : '' ?>" required>
            </div>

            <!-- Téléphone -->
            <div class="form-group">
                <label for="telephone">Téléphone</label>
                <input type="tel" name="telephone" id="telephone" value="<?= isset($_POST['telephone']) ? securiser($_POST['telephone']) : '' ?>" placeholder="0612345678">
            </div>

            <!-- ===== CHAMPS SPÉCIFIQUES AUX ARTISANS ===== -->
            <div id="champs-artisan" style="display: none;">
                <hr style="margin: 2rem 0;">
                <h3 style="color: var(--couleur-primaire); margin-bottom: 1rem;">Informations professionnelles</h3>

                <div class="form-group">
                    <label for="nom_entreprise" class="required">Nom de l'entreprise</label>
                    <input type="text" name="nom_entreprise" id="nom_entreprise" value="<?= isset($_POST['nom_entreprise']) ? securiser($_POST['nom_entreprise']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="siret" class="required">SIRET (14 chiffres)</label>
                    <input type="text" name="siret" id="siret" maxlength="14" value="<?= isset($_POST['siret']) ? securiser($_POST['siret']) : '' ?>" placeholder="12345678901234">
                </div>

                <div class="form-group">
                    <label for="specialite" class="required">Spécialité</label>
                    <input type="text" name="specialite" id="specialite" value="<?= isset($_POST['specialite']) ? securiser($_POST['specialite']) : '' ?>" placeholder="Ex: Plomberie, Électricité...">
                </div>

                <div class="form-group">
                    <label for="description">Description de votre activité</label>
                    <textarea name="description" id="description"><?= isset($_POST['description']) ? securiser($_POST['description']) : '' ?></textarea>
                </div>
            </div>

            <!-- Adresse -->
            <hr style="margin: 2rem 0;">
            <h3 style="color: var(--couleur-primaire); margin-bottom: 1rem;">Adresse</h3>

            <div class="form-group">
                <label for="adresse">Rue</label>
                <input type="text" name="adresse" id="adresse" value="<?= isset($_POST['adresse']) ? securiser($_POST['adresse']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="code_postal">Code postal</label>
                <input type="text" name="code_postal" id="code_postal" maxlength="5" value="<?= isset($_POST['code_postal']) ? securiser($_POST['code_postal']) : '' ?>">
            </div>

            <div class="form-group">
                <label for="ville">Ville</label>
                <input type="text" name="ville" id="ville" value="<?= isset($_POST['ville']) ? securiser($_POST['ville']) : '' ?>">
            </div>

            <!-- Bouton de soumission -->
            <button type="submit" class="btn btn-primary">S'inscrire</button>
        </form>

        <p style="text-align: center; margin-top: 1.5rem;">
            Vous avez déjà un compte ? <a href="connexion.php">Se connecter</a>
        </p>
    </div>

    <!-- Script JavaScript pour afficher/masquer les champs artisan -->
    <script>
        // Récupération des éléments du DOM
        const selectTypeCompte = document.getElementById('type_compte');
        const champsArtisan = document.getElementById('champs-artisan');

        // Fonction pour afficher/masquer les champs artisan
        function toggleChampsArtisan() {
            if (selectTypeCompte.value === 'artisan') {
                champsArtisan.style.display = 'block';
                // Rendre les champs obligatoires
                document.getElementById('nom_entreprise').required = true;
                document.getElementById('siret').required = true;
                document.getElementById('specialite').required = true;
            } else {
                champsArtisan.style.display = 'none';
                // Retirer l'obligation des champs
                document.getElementById('nom_entreprise').required = false;
                document.getElementById('siret').required = false;
                document.getElementById('specialite').required = false;
            }
        }

        // Écouter le changement de sélection
        selectTypeCompte.addEventListener('change', toggleChampsArtisan);

        // Appeler la fonction au chargement de la page
        toggleChampsArtisan();
    </script>
</body>
</html>
