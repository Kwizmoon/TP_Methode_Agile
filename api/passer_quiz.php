<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../config/Database.php';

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

$etudiant_id = $_SESSION['user_id'] ?? null;
if (!$etudiant_id) {
    repondre(401, ["success" => false, "message" => "Utilisateur non connecté"]);
}

if (($_SESSION['role'] ?? '') !== 'etudiant') {
    repondre(403, ["success" => false, "message" => "Accès réservé aux étudiants."]);
}

$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) {
    repondre(400, ["success" => false, "message" => "Corps JSON invalide"]);
}

$quiz_id = filter_var($data['quiz_id'] ?? null, FILTER_VALIDATE_INT);
$reponsesEtudiant = $data['reponses'] ?? [];

if (!$quiz_id) {
    repondre(400, ["success" => false, "message" => "Quiz non spécifié."]);
}
if (!is_array($reponsesEtudiant)) {
    repondre(400, ["success" => false, "message" => "Format de réponses invalide."]);
}

try {
    // 1. Quiz et statut
    $stmtQuiz = $pdo->prepare("SELECT id, statut FROM quiz WHERE id = ?");
    $stmtQuiz->execute([$quiz_id]);
    $quiz = $stmtQuiz->fetch();

    if (!$quiz) {
        repondre(404, ["success" => false, "message" => "Quiz introuvable."]);
    }
    if ($quiz['statut'] !== 'Publié') {
        repondre(403, ["success" => false, "message" => "Ce quiz n'est plus disponible."]);
    }

    // 2. Une seule tentative par étudiant et par quiz
    $stmtTentative = $pdo->prepare("SELECT id FROM tentatives_quiz WHERE etudiant_id = ? AND quiz_id = ?");
    $stmtTentative->execute([$etudiant_id, $quiz_id]);
    if ($stmtTentative->fetch()) {
        repondre(409, [
            "success"  => false,
            "message"  => "Vous avez déjà soumis une tentative pour ce quiz.",
            "redirect" => "confirmation_quiz.php?quiz_id=" . $quiz_id
        ]);
    }

    // 3. Questions du quiz
    $stmtQ = $pdo->prepare("SELECT id FROM questions WHERE quiz_id = ? ORDER BY id ASC");
    $stmtQ->execute([$quiz_id]);
    $questionIds = $stmtQ->fetchAll(PDO::FETCH_COLUMN);

    if (empty($questionIds)) {
        repondre(400, ["success" => false, "message" => "Ce quiz ne contient aucune question."]);
    }

    // 4. Validation et correction côté serveur
    $erreurs = [];
    $reponsesEvaluees = [];
    $score = 0;

    $stmtCheckRep = $pdo->prepare("SELECT id, est_vrai FROM reponses WHERE id = ? AND question_id = ?");

    foreach ($questionIds as $qId) {
        $qIdInt = (int) $qId;
        $rawRep = $reponsesEtudiant[$qIdInt] ?? $reponsesEtudiant[(string) $qIdInt] ?? null;

        if ($rawRep === null || $rawRep === '') {
            $erreurs["question_$qIdInt"] = "Réponse obligatoire.";
            continue;
        }

        $rId = filter_var($rawRep, FILTER_VALIDATE_INT);
        if (!$rId) {
            $erreurs["question_$qIdInt"] = "Réponse invalide.";
            continue;
        }

        $stmtCheckRep->execute([$rId, $qIdInt]);
        $repDb = $stmtCheckRep->fetch();

        if (!$repDb) {
            $erreurs["question_$qIdInt"] = "Cette réponse ne correspond pas à la question.";
            continue;
        }

        $estCorrecte = ((int) $repDb['est_vrai'] === 1);
        if ($estCorrecte) {
            $score++;
        }

        $reponsesEvaluees[$qIdInt] = [
            'reponse_id'   => $rId,
            'est_correcte' => $estCorrecte ? 1 : 0,
        ];
    }

    if (!empty($erreurs)) {
        repondre(400, [
            "success" => false,
            "message" => "Veuillez corriger les erreurs avant de soumettre.",
            "erreurs" => $erreurs
        ]);
    }

    // 5. Score et pourcentage
    $totalQuestions = count($questionIds);
    $pourcentage = round(($score / $totalQuestions) * 100, 2);

    // 6. Enregistrement atomique
    $pdo->beginTransaction();

    $pdo->prepare(
        "INSERT INTO tentatives_quiz (etudiant_id, quiz_id, score, total_questions, pourcentage)
         VALUES (?, ?, ?, ?, ?)"
    )->execute([$etudiant_id, $quiz_id, $score, $totalQuestions, $pourcentage]);

    $tentativeId = (int) $pdo->lastInsertId();

    $insertReponse = $pdo->prepare(
        "INSERT INTO reponses_etudiants
            (tentative_id, etudiant_id, quiz_id, question_id, reponse_id, est_correcte)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    foreach ($reponsesEvaluees as $qId => $eval) {
        $insertReponse->execute([
            $tentativeId, $etudiant_id, $quiz_id, $qId, $eval['reponse_id'], $eval['est_correcte']
        ]);
    }

    $pdo->commit();

    echo json_encode([
        "success"         => true,
        "tentative_id"    => $tentativeId,
        "score"           => $score,
        "total_questions" => $totalQuestions,
        "pourcentage"     => $pourcentage,
        "redirect"        => "confirmation_quiz.php?quiz_id=" . $quiz_id
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // 23000 = violation UNIQUE (double soumission simultanée)
    if ($e->getCode() === '23000') {
        repondre(409, [
            "success"  => false,
            "message"  => "Vous avez déjà soumis une tentative pour ce quiz.",
            "redirect" => "confirmation_quiz.php?quiz_id=" . $quiz_id
        ]);
    }

    error_log($e->getMessage());
    repondre(500, ["success" => false, "message" => "Erreur lors de la soumission."]);
}