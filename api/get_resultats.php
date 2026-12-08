<?php

header('Content-Type: application/json; charset=utf-8');
require_once '../middleware/auth.php';
require_once '../config/db.php'; // Adaptez selon votre fichier de connexion PDO

try {
    $enseignantId = $_SESSION['user_id'] ?? null;
    if (!$enseignantId) {
        echo json_encode(['success' => false, 'message' => 'Non authentifié.']);
        exit;
    }

    $quizId = $_GET['quiz_id'] ?? 'tous';
    $reussisSeulement = ($_GET['reussis_seulement'] ?? '0') === '1';

    // Requête d'exemple : récupère les tentatives des quiz appartenant à l'enseignant
    $sql = "
        SELECT
            t.id,
            u.nom AS etudiant_nom,
            q.titre AS quiz_titre,
            t.score,
            t.bonnes_reponses,
            t.mauvaises_reponses
        FROM tentatives t
        INNER JOIN quiz q ON q.id = t.quiz_id
        INNER JOIN utilisateurs u ON u.id = t.utilisateur_id
        WHERE q.utilisateur_id = :enseignant_id
    ";

    $params = [':enseignant_id' => $enseignantId];

    if ($quizId !== '' && $quizId !== 'tous') {
        $sql .= " AND q.id = :quiz_id";
        $params[':quiz_id'] = $quizId;
    }

    if ($reussisSeulement) {
        $sql .= " AND t.score >= 60";
    }

    $sql .= " ORDER BY t.score DESC, u.nom ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calcul de la moyenne de classe et du taux de réussite (>= 60 %) sur les résultats retournés
    $total = count($resultats);
    $sommeScores = 0;
    $nbReussis = 0;

    foreach ($resultats as $ligne) {
        $s = (float) ($ligne['score'] ?? 0);
        $sommeScores += $s;
        if ($s >= 60) {
            $nbReussis++;
        }
    }

    $moyenneClasse = $total > 0 ? round($sommeScores / $total, 1) : null;
    $tauxReussite = $total > 0 ? round(($nbReussis / $total) * 100, 1) : 0;

    echo json_encode([
        'success' => true,
        'resultats' => $resultats,
        'stats' => [
            'moyenne_classe' => $moyenneClasse,
            'taux_reussite' => $tauxReussite
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur lors de la récupération des résultats.'
    ]);
}