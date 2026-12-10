<?php
/**
 * API - Marquer les messages comme lus
 */
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

require_once __DIR__ . '/../config/database.php';
$pdo = getDBConnection();

$data = json_decode(file_get_contents('php://input'), true);

$conversationId = $data['conversation_id'] ?? '';
$senderId = $data['sender_id'] ?? '';
$pageId = $data['page_id'] ?? 0;

if (empty($conversationId) && (empty($senderId) || empty($pageId))) {
    http_response_code(400);
    echo json_encode(['error' => 'Paramètres manquants']);
    exit;
}

try {
    if (!empty($conversationId)) {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE fb_conversation_id = ? AND direction = 'inbound'");
        $stmt->execute([$conversationId]);
    } else {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND page_id = ? AND direction = 'inbound'");
        $stmt->execute([$senderId, $pageId]);
    }

    echo json_encode(['success' => true, 'updated' => $stmt->rowCount()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}