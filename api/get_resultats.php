<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../middleware/auth.php';
require_once '../config/Database.php';; // Adaptez si besoin (ex. ../config/database.php)

try {
    $enseignantId = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
    if (!$enseignantId) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Non authentifié.']);
        exit;
    }

    if (!isset($pdo) && isset($conn) && $conn instanceof PDO) {
        $pdo = $conn;
    }

    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new RuntimeException('Connexion PDO introuvable.');
    }

    $quizId = $_GET['quiz_id'] ?? 'tous';
    $reussisSeulement = ($_GET['reussis_seulement'] ?? '0') === '1';

    // Bonnes / mauvaises réponses calculées depuis tentatives_quiz (score & total_questions)
    // et croisées avec reponses_etudiants si des réponses détaillées existent.
    $sql = "
        SELECT
            tq.id,
            u.nom AS etudiant_nom,
            q.titre AS quiz_titre,
            tq.pourcentage AS score,
            CASE
                WHEN COUNT(re.id) > 0 THEN SUM(CASE WHEN re.est_correcte = 1 THEN 1 ELSE 0 END)
                ELSE tq.score
            END AS bonnes_reponses,
            CASE
                WHEN COUNT(re.id) > 0 THEN SUM(CASE WHEN re.est_correcte = 0 THEN 1 ELSE 0 END)
                ELSE GREATEST(tq.total_questions - tq.score, 0)
            END AS mauvaises_reponses,
            tq.total_questions,
            tq.date_soumission
        FROM tentatives_quiz tq
        INNER JOIN quiz q ON q.id = tq.quiz_id
        INNER JOIN users u ON u.id = tq.etudiant_id
        LEFT JOIN reponses_etudiants re ON re.tentative_id = tq.id
        WHERE q.user_id = :enseignant_id
    ";

    $params = [':enseignant_id' => (int) $enseignantId];

    if ($quizId !== '' && $quizId !== 'tous') {
        $sql .= " AND q.id = :quiz_id";
        $params[':quiz_id'] = (int) $quizId;
    }

    if ($reussisSeulement) {
        $sql .= " AND tq.pourcentage >= 60";
    }

    $sql .= "
        GROUP BY
            tq.id,
            u.nom,
            q.titre,
            tq.pourcentage,
            tq.score,
            tq.total_questions,
            tq.date_soumission
        ORDER BY tq.pourcentage DESC, tq.date_soumission DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total = count($resultats);
    $sommeScores = 0.0;
    $nbReussis = 0;

    foreach ($resultats as &$ligne) {
        $score = (float) ($ligne['score'] ?? 0);
        $ligne['score'] = $score;
        $ligne['bonnes_reponses'] = (int) ($ligne['bonnes_reponses'] ?? 0);
        $ligne['mauvaises_reponses'] = (int) ($ligne['mauvaises_reponses'] ?? 0);

        $sommeScores += $score;
        if ($score >= 60) {
            $nbReussis++;
        }
    }
    unset($ligne);

    $moyenneClasse = $total > 0 ? round($sommeScores / $total, 1) : null;
    $tauxReussite = $total > 0 ? round(($nbReussis / $total) * 100, 1) : 0.0;

    echo json_encode([
        'success' => true,
        'resultats' => $resultats,
        'stats' => [
            'moyenne_classe' => $moyenneClasse,
            'taux_reussite' => $tauxReussite,
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur : ' . $e->getMessage(),
    ]);
}