<?php
/**
 * ================================================
 * FICHIER DE CONFIGURATION DE LA BASE DE DONNÉES
 * ================================================
 * INSTRUCTIONS :
 * 1. Copiez ce fichier et renommez-le en "database.php"
 * 2. Modifiez les paramètres ci-dessous selon votre configuration
 */

// Démarrage de la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ================================================
// PARAMÈTRES DE CONNEXION À LA BASE DE DONNÉES
// ================================================
define('DB_HOST', 'localhost');        // Adresse du serveur MySQL
define('DB_NAME', 'site_artisans');    // Nom de la base de données
define('DB_USER', 'root');             // Nom d'utilisateur MySQL
define('DB_PASS', '');                 // Mot de passe MySQL
define('DB_CHARSET', 'utf8mb4');       // Encodage des caractères

// ================================================
// CRÉATION DE LA CONNEXION PDO
// ================================================
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_PERSISTENT => true
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

// ================================================
// FONCTIONS UTILITAIRES
// ================================================

function estConnecte() {
    return isset($_SESSION['utilisateur_id']);
}

function estArtisan() {
    return isset($_SESSION['type_compte']) && $_SESSION['type_compte'] === 'artisan';
}

function estClient() {
    return isset($_SESSION['type_compte']) && $_SESSION['type_compte'] === 'client';
}

function estAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

function verifierConnexion($page = 'connexion.php') {
    if (!estConnecte()) {
        header("Location: " . $page);
        exit();
    }
}

function verifierAdmin() {
    if (!estConnecte() || !estAdmin()) {
        header("Location: ../connexion.php");
        exit();
    }
}

function securiser($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

function genererTokenCSRF() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifierTokenCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
