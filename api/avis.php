<?php
/**
 * ================================================
 * API AVIS ET NOTATION
 * ================================================
 * Endpoint AJAX pour soumettre un avis sur un artisan
 */

require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

if (!estConnecte()) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit();
}

if (!estClient()) {
    echo json_encode(['success' => false, 'message' => 'Seuls les clients peuvent laisser un avis']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit();
}

$csrfToken   = $input['csrf_token'] ?? '';
$artisan_id  = isset($input['artisan_id']) ? (int) $input['artisan_id'] : 0;
$note        = isset($input['note']) ? (int) $input['note'] : 0;
$commentaire = trim($input['commentaire'] ?? '');

if (!verifierTokenCSRF($csrfToken)) {
    echo json_encode(['success' => false, 'message' => 'Token de sécurité invalide']);
    exit();
}

if ($artisan_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Artisan invalide']);
    exit();
}

if ($note < 1 || $note > 5) {
    echo json_encode(['success' => false, 'message' => 'La note doit être comprise entre 1 et 5']);
    exit();
}

$client_id = $_SESSION['utilisateur_id'];

try {
    // Vérifier que l'artisan existe
    $stmtCheck = $pdo->prepare("SELECT id FROM utilisateurs WHERE id = :id AND type_compte = 'artisan' AND compte_actif = 1");
    $stmtCheck->execute(['id' => $artisan_id]);
    if (!$stmtCheck->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Artisan introuvable']);
        exit();
    }

    // Vérifier que le client a eu au moins un RDV terminé avec cet artisan
    $stmtRdv = $pdo->prepare("
        SELECT COUNT(*) FROM rendez_vous
        WHERE id_client = :client AND id_artisan = :artisan AND statut = 'termine'
    ");
    $stmtRdv->execute(['client' => $client_id, 'artisan' => $artisan_id]);
    if ($stmtRdv->fetchColumn() == 0) {
        echo json_encode(['success' => false, 'message' => 'Vous devez avoir effectué un rendez-vous avec cet artisan pour laisser un avis']);
        exit();
    }

    // Insérer ou mettre à jour l'avis (un seul avis par client/artisan)
    $stmtUpsert = $pdo->prepare("
        INSERT INTO avis (id_client, id_artisan, note, commentaire, date_avis)
        VALUES (:client, :artisan, :note, :commentaire, NOW())
        ON DUPLICATE KEY UPDATE
            note = VALUES(note),
            commentaire = VALUES(commentaire),
            date_avis = NOW()
    ");
    $stmtUpsert->execute([
        'client' => $client_id,
        'artisan' => $artisan_id,
        'note' => $note,
        'commentaire' => $commentaire ?: null
    ]);

    // Récupérer la nouvelle moyenne
    $stmtMoy = $pdo->prepare("SELECT ROUND(AVG(note), 1) as moyenne, COUNT(*) as total FROM avis WHERE id_artisan = :artisan");
    $stmtMoy->execute(['artisan' => $artisan_id]);
    $stats = $stmtMoy->fetch();

    echo json_encode([
        'success' => true,
        'message' => 'Votre avis a été enregistré',
        'moyenne' => (float) $stats['moyenne'],
        'total' => (int) $stats['total']
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
}
