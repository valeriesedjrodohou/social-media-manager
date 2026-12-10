<?php
/**
 * API - Créer un contenu dans la bibliothèque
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

$title = trim($_POST['title'] ?? '');
$type = $_POST['type'] ?? 'text';
$contentText = trim($_POST['content_text'] ?? '');
$categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
$isTemplate = isset($_POST['is_template']) ? 1 : 0;
$tags = trim($_POST['tags'] ?? '');

if (empty($title)) {
    http_response_code(400);
    echo json_encode(['error' => 'Le titre est obligatoire']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO content_library (title, type, category_id, content_text, tags, is_template, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$title, $type, $categoryId, $contentText, $tags, $isTemplate, $_SESSION['user_id']]);

    echo json_encode([
        'success' => true,
        'id' => $pdo->lastInsertId(),
        'message' => 'Contenu ajouté avec succès'
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}