<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../config/Database.php';

if (!isset($pdo) && isset($conn) && $conn instanceof PDO) {
    $pdo = $conn;
}

$enseignantId = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
$tentativeId = filter_input(INPUT_GET, 'tentative_id', FILTER_VALIDATE_INT);

$tentative = null;
$details = [];

if ($enseignantId && $tentativeId) {
    // Vérifie que la tentative existe et appartient à un quiz de l'enseignant connecté
    // Adaptez "q.utilisateur_id" si votre colonne s'appelle autrement (ex. q.enseignant_id)
    $stmt = $pdo->prepare(
        "SELECT
            tq.id,
            tq.score,
            tq.total_questions,
            tq.pourcentage,
            tq.date_soumission,
            q.titre AS quiz_titre,
            u.nom AS etudiant_nom
         FROM tentatives_quiz tq
         INNER JOIN quiz q ON q.id = tq.quiz_id
         INNER JOIN users u ON u.id = tq.etudiant_id
         WHERE tq.id = :tentative_id
           AND q.user_id = :enseignant_id"
    );
    $stmt->execute([
        ':tentative_id' => $tentativeId,
        ':enseignant_id' => (int) $enseignantId,
    ]);
    $tentative = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($tentative) {
        // Adaptez qs.text / r.text si vos colonnes s'appellent question_texte / texte_reponse, etc.
        $stmtD = $pdo->prepare(
            "SELECT
                qs.text AS question,
                r.text AS reponse,
                re.est_correcte
             FROM reponses_etudiants re
             INNER JOIN questions qs ON qs.id = re.question_id
             INNER JOIN reponses r ON r.id = re.reponse_id
             WHERE re.tentative_id = :tentative_id
             ORDER BY qs.id ASC"
        );
        $stmtD->execute([':tentative_id' => (int) $tentative['id']]);
        $details = $stmtD->fetchAll(PDO::FETCH_ASSOC);
    }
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
    <title>Détail des réponses de l'étudiant</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php require_once __DIR__ . '/header.php'; ?>

<div class="dashboard resultats-page">

    <section class="quiz-header-card">
        <div class="quiz-header-top">
            <div>
                <span class="quiz-badge-count">Fiche étudiant</span>
                <h1><?= $tentative ? h($tentative['etudiant_nom']) : 'Résultat introuvable' ?></h1>
            </div>
            <button type="button" class="btn btn-sm" onclick="window.location.href='resultats.php'">
                Retour aux résultats
            </button>
        </div>

        <?php if ($tentative): ?>
            <?php
                $pourcentage = (float) $tentative['pourcentage'];
                $reussi = $pourcentage >= 60;
            ?>
            <p class="quiz-description">
                Quiz : <strong><?= h($tentative['quiz_titre']) ?></strong>
                <?php if (!empty($tentative['date_soumission'])): ?>
                    — Soumis le <?= h($tentative['date_soumission']) ?>
                <?php endif; ?>
            </p>
        <?php else: ?>
            <p class="quiz-description">
                Aucune tentative correspondante n'a été trouvée ou vous n'avez pas accès à ce résultat.
            </p>
        <?php endif; ?>
    </section>

    <?php if ($tentative): ?>
        <section class="resultats-stats-grid">
            <div class="card stat-card">
                <span class="stat-label">Note finale</span>
                <p class="stat-valeur">
                    <?= (int) $tentative['score'] ?> / <?= (int) $tentative['total_questions'] ?>
                    (<?= number_format($pourcentage, 1) ?> %)
                </p>
            </div>
            <div class="card stat-card">
                <span class="stat-label">Statut</span>
                <p class="stat-valeur">
                    <span class="badge-resultat <?= $reussi ? 'badge-reussi' : 'badge-echec' ?>">
                        <?= $reussi ? 'Réussi' : 'Échec' ?>
                    </span>
                </p>
            </div>
        </section>

        <section class="card resultats-table-card">
            <h2>Détail des réponses</h2>

            <?php if (!empty($details)): ?>
                <div style="margin-top: 1rem;">
                    <?php foreach ($details as $i => $d): ?>
                        <?php $ok = (int) $d['est_correcte'] === 1; ?>
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; padding: 0.85rem 1rem; margin-bottom: 0.65rem; border-radius: 8px; border: 1px solid <?= $ok ? '#86efac' : '#fca5a5' ?>; background-color: <?= $ok ? '#f0fdf4' : '#fef2f2' ?>;">
                            <div>
                                <strong>Q<?= $i + 1 ?> : <?= h($d['question']) ?></strong>
                                <div style="color: #475569; font-size: 0.92rem; margin-top: 0.3rem;">
                                    Réponse choisie : <strong><?= h($d['reponse']) ?></strong>
                                </div>
                            </div>
                            <span style="white-space: nowrap; font-weight: 700; color: <?= $ok ? '#15803d' : '#b91c1c' ?>;">
                                <?= $ok ? 'Correcte (1 pt)' : 'Incorrecte (0 pt)' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="etat-vide">Aucune réponse détaillée enregistrée pour cette tentative.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>

</div>

</body>
</html>