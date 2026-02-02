<?php
/**
 * ================================================
 * API GESTION DES RENDEZ-VOUS
 * ================================================
 * Endpoint AJAX pour accepter/refuser/terminer les RDV
 */

require_once '../config/database.php';

// Réponse JSON
header('Content-Type: application/json');

// Vérifier la méthode
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

// Vérifier la connexion
if (!estConnecte()) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit();
}

// Récupérer les données JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit();
}

$rdvId = isset($input['rdv_id']) ? (int) $input['rdv_id'] : 0;
$action = isset($input['action']) ? $input['action'] : '';
$csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';

// Vérification CSRF
if (!verifierTokenCSRF($csrfToken)) {
    echo json_encode(['success' => false, 'message' => 'Token de sécurité invalide']);
    exit();
}

// Validation des paramètres
if ($rdvId <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID de rendez-vous invalide']);
    exit();
}

if (!in_array($action, ['accepter', 'refuser', 'terminer'])) {
    echo json_encode(['success' => false, 'message' => 'Action invalide']);
    exit();
}

try {
    // Récupérer le rendez-vous
    $stmt = $pdo->prepare("SELECT * FROM rendez_vous WHERE id = :id");
    $stmt->execute(['id' => $rdvId]);
    $rdv = $stmt->fetch();

    if (!$rdv) {
        echo json_encode(['success' => false, 'message' => 'Rendez-vous non trouvé']);
        exit();
    }

    // Vérifier que l'utilisateur est l'artisan concerné
    if ($rdv['id_artisan'] !== $_SESSION['utilisateur_id']) {
        echo json_encode(['success' => false, 'message' => 'Action non autorisée']);
        exit();
    }

    // Déterminer le nouveau statut selon l'action
    $nouveauStatut = '';
    $message = '';

    switch ($action) {
        case 'accepter':
            if ($rdv['statut'] !== 'en_attente') {
                echo json_encode(['success' => false, 'message' => 'Ce rendez-vous ne peut plus être accepté']);
                exit();
            }
            $nouveauStatut = 'confirme';
            $message = 'Rendez-vous accepté avec succès';
            break;

        case 'refuser':
            if ($rdv['statut'] !== 'en_attente') {
                echo json_encode(['success' => false, 'message' => 'Ce rendez-vous ne peut plus être refusé']);
                exit();
            }
            $nouveauStatut = 'annule';
            $message = 'Rendez-vous refusé';
            break;

        case 'terminer':
            if ($rdv['statut'] !== 'confirme') {
                echo json_encode(['success' => false, 'message' => 'Ce rendez-vous ne peut pas être marqué comme terminé']);
                exit();
            }
            $nouveauStatut = 'termine';
            $message = 'Rendez-vous marqué comme terminé';
            break;
    }

    // Mettre à jour le statut
    $stmtUpdate = $pdo->prepare("UPDATE rendez_vous SET statut = :statut WHERE id = :id");
    $stmtUpdate->execute([
        'statut' => $nouveauStatut,
        'id' => $rdvId
    ]);

    echo json_encode([
        'success' => true,
        'message' => $message,
        'nouveau_statut' => $nouveauStatut
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
}
