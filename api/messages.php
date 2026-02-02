<?php
/**
 * ================================================
 * API MESSAGERIE
 * ================================================
 * Endpoint AJAX pour envoyer et recevoir des messages
 */

require_once '../config/database.php';

// Réponse JSON
header('Content-Type: application/json');

// Vérifier la connexion
if (!estConnecte()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit();
}

$utilisateur_id = $_SESSION['utilisateur_id'];

// =============================================
// LECTURE DES MESSAGES (GET)
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = isset($_GET['action']) ? $_GET['action'] : '';

    if ($action === 'lire') {
        $correspondant_id = isset($_GET['avec']) ? (int) $_GET['avec'] : 0;
        $depuis_id = isset($_GET['depuis']) ? (int) $_GET['depuis'] : 0;

        if ($correspondant_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Correspondant invalide']);
            exit();
        }

        try {
            // Récupérer les messages - utiliser des paramètres distincts
            if ($depuis_id > 0) {
                $sql = "SELECT id, id_expediteur, id_destinataire, contenu, date_envoi, lu
                        FROM messages
                        WHERE (
                            (id_expediteur = :user1 AND id_destinataire = :correspondant1)
                            OR (id_expediteur = :correspondant2 AND id_destinataire = :user2)
                        )
                        AND id > :depuis
                        ORDER BY date_envoi ASC";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'user1' => $utilisateur_id,
                    'correspondant1' => $correspondant_id,
                    'correspondant2' => $correspondant_id,
                    'user2' => $utilisateur_id,
                    'depuis' => $depuis_id
                ]);
            } else {
                $sql = "SELECT id, id_expediteur, id_destinataire, contenu, date_envoi, lu
                        FROM messages
                        WHERE (
                            (id_expediteur = :user1 AND id_destinataire = :correspondant1)
                            OR (id_expediteur = :correspondant2 AND id_destinataire = :user2)
                        )
                        ORDER BY date_envoi ASC";

                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    'user1' => $utilisateur_id,
                    'correspondant1' => $correspondant_id,
                    'correspondant2' => $correspondant_id,
                    'user2' => $utilisateur_id
                ]);
            }

            $messages = $stmt->fetchAll();

            // Marquer les messages reçus comme lus
            $stmtLu = $pdo->prepare("
                UPDATE messages SET lu = TRUE
                WHERE id_expediteur = :correspondant AND id_destinataire = :user AND lu = FALSE
            ");
            $stmtLu->execute([
                'correspondant' => $correspondant_id,
                'user' => $utilisateur_id
            ]);

            echo json_encode([
                'success' => true,
                'messages' => $messages,
                'utilisateur_id' => $utilisateur_id
            ]);

        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Erreur serveur: ' . $e->getMessage()]);
        }

        exit();
    }

    // Action pour compter les messages non lus
    if ($action === 'non_lus') {
        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as total FROM messages
                WHERE id_destinataire = :user AND lu = FALSE
            ");
            $stmt->execute(['user' => $utilisateur_id]);
            $result = $stmt->fetch();

            echo json_encode([
                'success' => true,
                'non_lus' => (int) $result['total']
            ]);

        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
        }

        exit();
    }

    echo json_encode(['success' => false, 'message' => 'Action invalide']);
    exit();
}

// =============================================
// ENVOI DE MESSAGE (POST)
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupérer les données JSON
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Données invalides']);
        exit();
    }

    $action = isset($input['action']) ? $input['action'] : '';
    $csrfToken = isset($input['csrf_token']) ? $input['csrf_token'] : '';

    // Vérification CSRF
    if (!verifierTokenCSRF($csrfToken)) {
        echo json_encode(['success' => false, 'message' => 'Token de sécurité invalide']);
        exit();
    }

    if ($action === 'envoyer') {
        $destinataire_id = isset($input['destinataire']) ? (int) $input['destinataire'] : 0;
        $contenu = isset($input['contenu']) ? trim($input['contenu']) : '';

        // Validation
        if ($destinataire_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Destinataire invalide']);
            exit();
        }

        if (empty($contenu)) {
            echo json_encode(['success' => false, 'message' => 'Le message ne peut pas être vide']);
            exit();
        }

        if (strlen($contenu) > 5000) {
            echo json_encode(['success' => false, 'message' => 'Message trop long (max 5000 caractères)']);
            exit();
        }

        // Empêcher de s'envoyer des messages à soi-même
        if ($destinataire_id === $utilisateur_id) {
            echo json_encode(['success' => false, 'message' => 'Vous ne pouvez pas vous envoyer un message']);
            exit();
        }

        try {
            // Vérifier que le destinataire existe
            $stmtCheck = $pdo->prepare("SELECT id FROM utilisateurs WHERE id = :id AND compte_actif = 1");
            $stmtCheck->execute(['id' => $destinataire_id]);

            if (!$stmtCheck->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Destinataire introuvable']);
                exit();
            }

            // Insérer le message
            $stmtInsert = $pdo->prepare("
                INSERT INTO messages (id_expediteur, id_destinataire, contenu, date_envoi)
                VALUES (:expediteur, :destinataire, :contenu, NOW())
            ");
            $stmtInsert->execute([
                'expediteur' => $utilisateur_id,
                'destinataire' => $destinataire_id,
                'contenu' => $contenu
            ]);

            $messageId = $pdo->lastInsertId();

            // Récupérer le message inséré pour le retourner
            $stmtMsg = $pdo->prepare("SELECT * FROM messages WHERE id = :id");
            $stmtMsg->execute(['id' => $messageId]);
            $nouveauMessage = $stmtMsg->fetch();

            echo json_encode([
                'success' => true,
                'message' => 'Message envoyé',
                'id' => $messageId,
                'nouveau_message' => $nouveauMessage
            ]);

        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'envoi: ' . $e->getMessage()]);
        }

        exit();
    }

    echo json_encode(['success' => false, 'message' => 'Action invalide']);
    exit();
}

// Méthode non autorisée
http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
