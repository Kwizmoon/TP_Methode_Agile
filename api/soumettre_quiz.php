<?php
require_once '../middleware/auth.php';
require __DIR__ . '/../config/Database.php';

// Au cas où auth.php ne démarre pas déjà la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$quiz_id = $_GET['id'] ?? $_GET['quiz_id'] ?? null;

if (!$quiz_id) {
    die("Quiz non spécifié.");
}

// Vérification du quiz et de son statut (GET et POST)
try {
    $stmtQuiz = $pdo->prepare("SELECT * FROM quiz WHERE id = ?");
    $stmtQuiz->execute([$quiz_id]);
    $quiz = $stmtQuiz->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die("Erreur : " . $e->getMessage());
}

if (!$quiz) {
    die("Quiz introuvable.");
}

if ($quiz['statut'] !== 'Publié') {
    die("Ce quiz n'est plus disponible.");
}

$check = $pdo->prepare("SELECT 1 FROM tentatives_quiz WHERE etudiant_id = ? AND quiz_id = ?");
$check->execute([$_SESSION['user_id'], $quiz_id]);
if ($check->fetchColumn()) {
    header("Location: confirmation_quiz.php?quiz_id=" . (int) $quiz_id);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $reponsesEtudiant = $_POST['reponses'] ?? [];
    $etudiant_id = $_SESSION['user_id'] ?? null;

    if (!$etudiant_id) {
        die("Utilisateur non connecté.");
    }

    try {
        // 1. Questions du quiz
        $stmtQ = $pdo->prepare("SELECT id FROM questions WHERE quiz_id = ?");
        $stmtQ->execute([$quiz_id]);
        $questions = $stmtQ->fetchAll(PDO::FETCH_COLUMN);

        // 2. Chaque question doit avoir une réponse
        foreach ($questions as $qId) {
            if (empty($reponsesEtudiant[$qId])) {
                header("Location: passer_quiz.php?id=$quiz_id&erreur=incomplet");
                exit;
            }
        }

        // 3. Réponses valides de ce quiz (id => question_id, est_vrai)
        $stmtV = $pdo->prepare(
            "SELECT r.id, r.question_id, r.est_vrai
             FROM reponses r
             JOIN questions q ON q.id = r.question_id
             WHERE q.quiz_id = ?"
        );
        $stmtV->execute([$quiz_id]);
        $valides = [];
        foreach ($stmtV->fetchAll() as $r) {
            $valides[(int) $r['id']] = $r;
        }

        // 4. Correction côté serveur
        $score = 0;
        $details = [];
        foreach ($questions as $qId) {
            $rId = (int) $reponsesEtudiant[$qId];
            if (!isset($valides[$rId]) || (int) $valides[$rId]['question_id'] !== (int) $qId) {
                throw new Exception("Réponse invalide.");
            }
            $correcte = (int) $valides[$rId]['est_vrai'];
            $score += $correcte;
            $details[] = [(int) $qId, $rId, $correcte];
        }

        $total = count($questions);
        $pourcentage = $total > 0 ? round($score * 100 / $total, 2) : 0;

        // 5. Enregistrement atomique
        $pdo->beginTransaction();

        $pdo->prepare(
            "INSERT INTO tentatives_quiz (etudiant_id, quiz_id, score, total_questions, pourcentage)
             VALUES (?, ?, ?, ?, ?)"
        )->execute([$etudiant_id, $quiz_id, $score, $total, $pourcentage]);

        $tentativeId = $pdo->lastInsertId();

        $insertion = $pdo->prepare(
            "INSERT INTO reponses_etudiants
             (tentative_id, etudiant_id, quiz_id, question_id, reponse_id, est_correcte)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        foreach ($details as [$qId, $rId, $correcte]) {
            $insertion->execute([$tentativeId, $etudiant_id, $quiz_id, $qId, $rId, $correcte]);
        }

      $pdo->commit();

header(
    "Location: resultat_quiz.php?quiz_id=" .
    (int)$quiz_id .
    "&score=" . $score .
    "&total=" . $total .
    "&pourcentage=" . $pourcentage
);
exit;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();

        // 23000 = violation UNIQUE: quiz déjà passé
        if ($e->getCode() === '23000') {
            header("Location: confirmation_quiz.php?quiz_id=" . (int) $quiz_id);
            exit;
        }
        error_log($e->getMessage());
        die("Erreur lors de la soumission.");
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        die("Erreur lors de la soumission : " . $e->getMessage());
    }
}
?>
