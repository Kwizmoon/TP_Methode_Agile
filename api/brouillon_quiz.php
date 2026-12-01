<?php
session_start();
require __DIR__ . '/../config/Database.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$quizId = $data['quiz_id'] ?? null;

if (!$quizId) {
    echo json_encode(['success' => false, 'message' => 'Quiz manquant.']);
    exit;
}

$stmt = $pdo->prepare("UPDATE quiz SET statut = 'Brouillon' WHERE id = ?");
$ok = $stmt->execute([$quizId]);

echo json_encode(['success' => $ok, 'message' => $ok ? '' : 'Erreur lors de la mise à jour.']);