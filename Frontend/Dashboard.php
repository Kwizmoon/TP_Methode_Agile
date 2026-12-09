<?php

require_once '../middleware/auth.php';

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Enseignant</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<?php require_once 'header.php'; ?>

<div class="dashboard">

    <div class="welcome-card">
        <h1>Bienvenue <?= htmlspecialchars($_SESSION['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?></h1>
        <p>Gérez vos quiz et consultez les résultats de vos étudiants.</p>
    </div>

    <div class="dashboard-grid">

        <div class="card">
            <h2>Créer un Quiz</h2>
            <p>Commencer une nouvelle évaluation.</p>
            <button class="btn" onclick="window.location.href='creer_quiz.php'">Accéder</button>
        </div>

        <div class="card">
            <h2>Mes Quiz</h2>
            <p>Modifier ou consulter vos quiz.</p>
            <button class="btn"  onclick="window.location.href='mesQuiz.php'">Accéder</button>
        </div>

        <div class="card" >
            <h2>Résultats</h2>
            <p>Suivre les performances des étudiants.</p>
            <button class="btn" onclick="window.location.href='resultat.php'">Accéder</button>
        </div>

    </div>

</div>

</body>
</html>
