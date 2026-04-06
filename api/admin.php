<?php
/**
 * ================================================
 * API ADMINISTRATION
 * ================================================
 * Endpoint AJAX pour les actions d'administration
 */

require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

if (!estConnecte() || !estAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès refusé']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit();
}

$csrfToken = $input['csrf_token'] ?? '';
if (!verifierTokenCSRF($csrfToken)) {
    echo json_encode(['success' => false, 'message' => 'Token de sécurité invalide']);
    exit();
}

$action  = $input['action'] ?? '';
$user_id = isset($input['user_id']) ? (int) $input['user_id'] : 0;

if ($user_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Identifiant invalide']);
    exit();
}

// Empêcher de se désactiver soi-même
if ($user_id === $_SESSION['utilisateur_id']) {
    echo json_encode(['success' => false, 'message' => 'Vous ne pouvez pas modifier votre propre compte']);
    exit();
}

try {
    // Vérifier que l'utilisateur existe et n'est pas admin
    $stmt = $pdo->prepare("SELECT id, is_admin FROM utilisateurs WHERE id = :id");
    $stmt->execute(['id' => $user_id]);
    $u = $stmt->fetch();

    if (!$u) {
        echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable']);
        exit();
    }

    if ($u['is_admin']) {
        echo json_encode(['success' => false, 'message' => 'Impossible de modifier un compte administrateur']);
        exit();
    }

    if ($action === 'desactiver') {
        $stmtUpdate = $pdo->prepare("UPDATE utilisateurs SET compte_actif = FALSE WHERE id = :id");
        $stmtUpdate->execute(['id' => $user_id]);
        echo json_encode(['success' => true, 'message' => 'Compte désactivé avec succès']);

    } elseif ($action === 'activer') {
        $stmtUpdate = $pdo->prepare("UPDATE utilisateurs SET compte_actif = TRUE WHERE id = :id");
        $stmtUpdate->execute(['id' => $user_id]);
        echo json_encode(['success' => true, 'message' => 'Compte activé avec succès']);

    } else {
        echo json_encode(['success' => false, 'message' => 'Action invalide']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
}
