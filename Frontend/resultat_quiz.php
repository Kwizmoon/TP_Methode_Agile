<?php

$quizId = $_GET['quiz_id'] ?? '';
$score = $_GET['score'] ?? 0;
$total = $_GET['total'] ?? 0;
$pourcentage = $_GET['pourcentage'] ?? 0;

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Résultat du Quiz</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header class="main-header">
    <a href="accueil.php">Kwizmoon</a>
</header>

<div class="dashboard">

    <div class="welcome-card">
        <h1>Résultat du Quiz</h1>
    </div>

    <div class="card">

        <h2>
            Score : <?= htmlspecialchars($score) ?>
            / <?= htmlspecialchars($total) ?>
        </h2>

        <h2>
            Pourcentage :
            <?= htmlspecialchars($pourcentage) ?>%
        </h2>

    </div>

    <div class="card">
        <a href="accueil.php">
            Retour à l'accueil
        </a>
    </div>

</div>

</body>

</html>