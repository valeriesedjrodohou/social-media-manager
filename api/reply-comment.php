<?php
/**
 * API - Sauvegarder une réponse à un commentaire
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

$commentId = (int)($data['comment_id'] ?? 0);
$replyText = trim($data['reply_text'] ?? '');

if ($commentId <= 0 || empty($replyText)) {
    http_response_code(400);
    echo json_encode(['error' => 'Paramètres invalides']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        UPDATE comments 
        SET is_replied = 1, reply_text = ?, replied_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$replyText, $commentId]);

    echo json_encode([
        'success' => true,
        'reply_text' => $replyText,
        'replied_at' => date('Y-m-d H:i:s')
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}