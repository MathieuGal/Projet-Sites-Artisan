<?php
/**
 * ================================================
 * PAGE DE DÉCONNEXION
 * ================================================
 * Détruit la session et déconnecte l'utilisateur
 */

// Inclusion du fichier de configuration
require_once 'config/database.php';

// ================================================
// DESTRUCTION DE LA SESSION
// ================================================

// 1. Vider toutes les variables de session
$_SESSION = [];

// 2. Détruire le cookie de session si il existe
if (isset($_COOKIE[session_name()])) {
    setcookie(
        session_name(),      // Nom du cookie de session
        '',                  // Valeur vide
        time() - 3600,       // Date d'expiration dans le passé
        '/'                  // Chemin
    );
}

// 3. Détruire la session côté serveur
session_destroy();

// ================================================
// REDIRECTION VERS LA PAGE DE CONNEXION
// ================================================
header("Location: connexion.php");
exit();
?>
