<?php

session_start();
require __DIR__ . '/../config/Database.php';

header("Content-Type: application/json; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false]);
    exit;
}

if (empty($_SESSION['authenticated']) || ($_SESSION['role'] ?? '') !== 'enseignant') {
    http_response_code(401);
    echo json_encode(['success' => false]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$quizId = filter_var($data['quiz_id'] ?? null, FILTER_VALIDATE_INT);

if (!$quizId) {
    http_response_code(400);
    echo json_encode(['success' => false]);
    exit;
}

$suppression = $pdo->prepare('DELETE FROM quiz WHERE id = :id AND user_id = :user_id');
$suppression->execute([
    'id' => $quizId,
    'user_id' => $_SESSION['user_id'] ?? $_SESSION['id'] ?? null
]);

echo json_encode(['success' => $suppression->rowCount() > 0]);
