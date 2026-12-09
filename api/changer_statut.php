<?php

session_start();
require __DIR__ . '/../config/Database.php';

header("Content-Type: application/json; charset=utf-8");

function repondre(int $code, array $payload): void
{
    http_response_code($code);
    echo json_encode($payload);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    repondre(405, ["success" => false, "message" => "Méthode non autorisée"]);
}

// Seul un enseignant connecté peut changer le statut
if (empty($_SESSION['authenticated']) || ($_SESSION['role'] ?? '') !== 'enseignant') {
    repondre(401, ["success" => false, "message" => "Accès non autorisé"]);
}

$enseignantId = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;

$data = json_decode(file_get_contents("php://input"), true);
$quizId = filter_var($data['quiz_id'] ?? null, FILTER_VALIDATE_INT);
$statut = $data['statut'] ?? null;

if (!$quizId || !in_array($statut, ['Publié', 'Brouillon'], true)) {
    repondre(400, ["success" => false, "message" => "Requête invalide."]);
}

try {
    // Le quiz doit appartenir à l'enseignant connecté
    $verif = $pdo->prepare("SELECT id FROM quiz WHERE id = ? AND user_id = ?");
    $verif->execute([$quizId, $enseignantId]);

    if (!$verif->fetch()) {
        repondre(404, ["success" => false, "message" => "Quiz introuvable."]);
    }

    // Un quiz sans question ne peut pas être publié
    if ($statut === 'Publié') {
        $nb = $pdo->prepare("SELECT COUNT(*) FROM questions WHERE quiz_id = ?");
        $nb->execute([$quizId]);

        if ((int) $nb->fetchColumn() === 0) {
            repondre(400, ["success" => false, "message" => "Ajoutez au moins une question avant de publier."]);
        }
    }

    $maj = $pdo->prepare("UPDATE quiz SET statut = ? WHERE id = ?");
    $maj->execute([$statut, $quizId]);

    echo json_encode(["success" => true, "statut" => $statut]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    repondre(500, ["success" => false, "message" => "Erreur lors du changement de statut."]);
}