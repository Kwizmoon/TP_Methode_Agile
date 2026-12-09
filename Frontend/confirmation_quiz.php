<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../config/Database.php';

$quiz_id = filter_input(INPUT_GET, 'quiz_id', FILTER_VALIDATE_INT);

$tentative = null;
$details = [];

if ($quiz_id) {
    // Tentative de l'étudiant connecté pour ce quiz
    $stmt = $pdo->prepare(
        "SELECT t.id, q.titre, t.score, t.total_questions, t.pourcentage
         FROM tentatives_quiz t
         JOIN quiz q ON q.id = t.quiz_id
         WHERE t.etudiant_id = ? AND t.quiz_id = ?"
    );
    $stmt->execute([$_SESSION['user_id'], $quiz_id]);
    $tentative = $stmt->fetch();

    // Détail par question: texte, réponse choisie, point obtenu (1 = correcte, 0 = incorrecte)
    if ($tentative) {
        $stmtD = $pdo->prepare(
            "SELECT qs.text AS question, r.text AS reponse, re.est_correcte
             FROM reponses_etudiants re
             JOIN questions qs ON qs.id = re.question_id
             JOIN reponses r   ON r.id  = re.reponse_id
             WHERE re.tentative_id = ?
             ORDER BY qs.id ASC"
        );
        $stmtD->execute([$tentative['id']]);
        $details = $stmtD->fetchAll();
    }
}

// Pas de tentative pour ce quiz: retour au tableau de bord
if (!$tentative) {
    header("Location: " . ($_SESSION['dashboard'] ?? 'accueil.php'));
    exit;
}

function h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultat du quiz</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require_once __DIR__ . '/header.php'; ?>

    <main class="main-quiz-unique" style="text-align: center;">
        <h2 style="color: #16a34a; font-size: 2rem; margin-bottom: 1rem;">Quiz soumis avec succès !</h2>

        <p style="color: #475569; margin-bottom: 0.5rem;"><?= h($tentative['titre']) ?></p>

        <p style="font-size: 1.5rem; font-weight: 700; margin-bottom: 2rem;">
            Score : <?= (int) $tentative['score'] ?> / <?= (int) $tentative['total_questions'] ?>
            (<?= (float) $tentative['pourcentage'] ?>%)
        </p>

        <?php if (!empty($details)): ?>
            <h3 style="color: #1e293b; margin-bottom: 0.75rem;">Détail par question</h3>

            <div style="text-align: left; margin-bottom: 2rem;">
                <?php foreach ($details as $i => $d): ?>
                    <?php $ok = (int) $d['est_correcte'] === 1; ?>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; padding: 0.75rem 1rem; margin-bottom: 0.5rem; border-radius: 8px; border: 1px solid <?= $ok ? '#86efac' : '#fca5a5' ?>; background-color: <?= $ok ? '#f0fdf4' : '#fef2f2' ?>;">
                        <div>
                            <strong style="color: #1e293b;">Q<?= $i + 1 ?> : <?= h($d['question']) ?></strong>
                            <div style="color: #64748b; font-size: 0.9rem; margin-top: 0.25rem;">
                                Votre réponse : <?= h($d['reponse']) ?>
                            </div>
                        </div>
                        <span style="white-space: nowrap; font-weight: 700; color: <?= $ok ? '#15803d' : '#b91c1c' ?>;">
                            Q<?= $i + 1 ?> = <?= $ok ? 1 : 0 ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a href="<?= h($_SESSION['dashboard'] ?? 'accueil.php') ?>" class="btn" style="display: inline-block; text-decoration: none; padding: 0.75rem 1.5rem; background-color: #2563eb; color: white; border-radius: 6px;">Retour au tableau de bord</a>
    </main>
</body>
</html>