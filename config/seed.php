<?php
// RÉINITIALISATION DES DONNÉES (destructif)
// - vide quiz, questions, reponses, tentatives_quiz, reponses_etudiants
// - supprime tous les utilisateurs sauf l'enseignant Farid
// - insère les 4 étudiants et les 2 quiz
//
// Lancer UNE seule fois:
//   php seed.php
//   ou http://localhost/.../config/seed.php?confirmer=oui

if (PHP_SAPI !== 'cli' && ($_GET['confirmer'] ?? '') !== 'oui') {
    exit("Script destructif. Ajoute ?confirmer=oui à l'URL pour continuer.");
}

$pdo = new PDO('mysql:host=localhost;dbname=Quiz;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// Étudiants: nom => mot de passe
$etudiants = [
    'Paul'   => 'Paul2026',
    'Samia'  => 'Samia2026',
    'Iliane' => 'Iliane2026',
    'Ilias'  => 'Ilias2026',
];

// Quiz: chaque réponse est [texte, estVrai].
// Les photos ne montrent pas les bonnes réponses: les `true` ci-dessous sont à VÉRIFIER.
$quizzes = [
    [
        'titre'       => 'Approche traditionnelle',
        'description' => 'Quiz : approche traditionnelle de la gestion de projet.',
        'questions'   => [
            ['Une définition du projet garantit :', [
                ['La compréhension des rôles et des responsabilités entre les différents membres de l’équipe du projet dans la réalisation des exigences du projet.', false],
                ['La compréhension commune de l’objectif, des exigences, des besoins financiers, des risques et des contraintes du projet.', true],
                ['La réduction des conflits entre les membres de l’équipe du projet.', false],
            ]],
            ['Qui est le principal décideur en cas de changement majeur dans la livraison du projet ?', [
                ['Le mandataire.', false],
                ['L’équipe du projet', false],
                ['Le chef de projet.', false],
                ['Le promoteur.', true],   // À VÉRIFIER
            ]],
            ['Parmi les informations suivantes, lesquelles sont de la responsabilité du chef de projet ?', [
                ['Affecter le personnel', false],
                ['Planifier le projet', false],
                ['Identifier les tâches à réaliser', false],
                ['Évaluer la performance de l’équipe', false],
                ['Tous les choix sont corrects.', true],
            ]],
            ['Un projet est défini comme étant unique et temporaire, avec un début et une fin indéfinie.', [
                ['Faux', true],
                ['Vrai', false],
            ]],
        ],
    ],
    [
        'titre'       => 'Approche Agile',
        'description' => 'Quiz : approche Agile de la gestion de projet.',
        'questions'   => [
            ['L’approche Agile est une approche basée sur la prédiction', [
                ['Faux', true],
                ['Vrai', false],
            ]],
            ['L’objectif de chaque sprint est de produire des fonctionnalités entièrement fonctionnelles', [
                ['Faux', false],
                ['Vrai', true],
            ]],
            ['En quelle année a été écrit le Manifeste Agile ?', [
                ['2000', false],
                ['2013', false],
                ['2005', false],
                ['2001', true],
                ['2017', false],
            ]],
            ['Quand une réunion est effectuée avec l’équipe Agile (exemple l’équipe de Scrum Master) ?', [
                ['Chaque fois que l’équipe suggère', false],
                ['À la fin de chaque Sprint', true],   // À VÉRIFIER
                ['En cas de besoin', false],
                ['Chaque fois que le Product Owner suggère', false],
                ['Chaque fois que le Scrum Master suggère', false],
            ]],
        ],
    ],
];

try {
    // L'enseignant à conserver
    $profId = $pdo->query("SELECT id FROM users WHERE nom = 'Farid' AND role = 'enseignant' LIMIT 1")->fetchColumn();
    if (!$profId) {
        exit("Enseignant Farid introuvable: rien n'a été modifié.");
    }

    // Vidage (TRUNCATE valide implicitement, donc hors transaction)
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['reponses_etudiants', 'tentatives_quiz', 'reponses', 'questions', 'quiz'] as $table) {
        $pdo->exec("TRUNCATE TABLE `$table`");
    }
    $pdo->prepare('DELETE FROM users WHERE id <> ?')->execute([$profId]);
    $pdo->exec('ALTER TABLE users AUTO_INCREMENT = 1');
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    // Insertion
    $pdo->beginTransaction();

    $insUser = $pdo->prepare('INSERT INTO users (nom, mot_de_passe, role) VALUES (?, ?, ?)');
    foreach ($etudiants as $nom => $mdp) {
        $insUser->execute([$nom, password_hash($mdp, PASSWORD_DEFAULT), 'etudiant']);
    }

    $insQuiz = $pdo->prepare("INSERT INTO quiz (titre, description, statut, user_id) VALUES (?, ?, 'Publié', ?)");
    $insQ    = $pdo->prepare('INSERT INTO questions (text, quiz_id) VALUES (?, ?)');
    $insR    = $pdo->prepare('INSERT INTO reponses (text, est_vrai, question_id) VALUES (?, ?, ?)');

    foreach ($quizzes as $quiz) {
        $insQuiz->execute([$quiz['titre'], $quiz['description'], $profId]);
        $quizId = (int) $pdo->lastInsertId();

        foreach ($quiz['questions'] as [$texte, $reponses]) {
            $insQ->execute([$texte, $quizId]);
            $questionId = (int) $pdo->lastInsertId();

            foreach ($reponses as [$rTexte, $estVrai]) {
                $insR->execute([$rTexte, $estVrai ? 1 : 0, $questionId]);
            }
        }
    }

    $pdo->commit();
    echo "Terminé: " . count($etudiants) . " étudiants et " . count($quizzes) . " quiz insérés.";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    exit('Erreur: ' . $e->getMessage());
}