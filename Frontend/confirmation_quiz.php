<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../config/Database.php';

$quiz_id = filter_input(INPUT_GET, 'quiz_id', FILTER_VALIDATE_INT);

$tentative = null;
if ($quiz_id) {
    $stmt = $pdo->prepare(
        "SELECT q.titre, t.score, t.total_questions, t.pourcentage
         FROM tentatives_quiz t
         JOIN quiz q ON q.id = t.quiz_id
         WHERE t.etudiant_id = ? AND t.quiz_id = ?"
    );
    $stmt->execute([$_SESSION['user_id'], $quiz_id]);
    $tentative = $stmt->fetch();
}

// Pas de tentative pour ce quiz: retour au tableau de bord
if (!$tentative) {
    header("Location: " . ($_SESSION['dashboard'] ?? 'accueil.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Soumis</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require_once __DIR__ . '/header.php'; ?>

    <main class="main-quiz-unique" style="text-align: center;">
        <h2 style="color: #16a34a; font-size: 2rem; margin-bottom: 1rem;">Quiz soumis avec succès !</h2>
        <p style="color: #475569; margin-bottom: 0.5rem;">
            <?= htmlspecialchars($tentative['titre'], ENT_QUOTES, 'UTF-8') ?>
        </p>
        <p style="font-size: 1.5rem; font-weight: 700; margin-bottom: 2rem;">
            Score : <?= (int) $tentative['score'] ?> / <?= (int) $tentative['total_questions'] ?>
            (<?= (float) $tentative['pourcentage'] ?>%)
        </p>
        <a href="<?= htmlspecialchars($_SESSION['dashboard'], ENT_QUOTES, 'UTF-8') ?>" class="btn" style="display: inline-block; text-decoration: none; padding: 0.75rem 1.5rem; background-color: #2563eb; color: white; border-radius: 6px;">Retour au tableau de bord</a>
    </main>
</body>
</html>