<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../config/Database.php';

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

$etudiant_id = $_SESSION['user_id'] ?? null;

if (!$etudiant_id) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Utilisateur non connecté."]);
    exit;
}
if (($_SESSION['role'] ?? '') !== 'etudiant') {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Accès réservé aux étudiants."]);
    exit;
}

try {
    $requete = $pdo->prepare(
        "SELECT q.id,
                q.titre,
                q.description,
                COUNT(qs.id) AS nb_questions,
                CASE WHEN tq.id IS NOT NULL THEN 1 ELSE 0 END AS deja_fait,
                tq.score,
                tq.total_questions,
                tq.pourcentage
         FROM quiz q
         LEFT JOIN questions qs
            ON qs.quiz_id = q.id
         LEFT JOIN tentatives_quiz tq
            ON tq.quiz_id = q.id
           AND tq.etudiant_id = :etudiant_id
         WHERE q.statut = 'Publié'
         GROUP BY q.id, q.titre, q.description, tq.id, tq.score, tq.total_questions, tq.pourcentage
         HAVING nb_questions > 0
         ORDER BY q.id DESC"
    );
    $requete->execute(['etudiant_id' => $etudiant_id]);
    $quizList = $requete->fetchAll();

    foreach ($quizList as &$item) {
        $item['id']              = (int) $item['id'];
        $item['nb_questions']    = (int) $item['nb_questions'];
        $item['deja_fait']       = ((int) $item['deja_fait'] === 1);
        $item['score']           = $item['score'] !== null ? (int) $item['score'] : null;
        $item['total_questions'] = $item['total_questions'] !== null ? (int) $item['total_questions'] : null;
        $item['pourcentage']     = $item['pourcentage'] !== null ? (float) $item['pourcentage'] : null;
    }
    unset($item);

    echo json_encode(["success" => true, "quiz" => $quizList]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Erreur lors du chargement des quiz."]);
}