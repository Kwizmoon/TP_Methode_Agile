<?php
// À lancer UNE SEULE FOIS (navigateur ou `php setup.php`), puis à protéger ou supprimer.

$host     = 'localhost';
$username = 'root';
$password = '';
$dbname   = 'Quiz';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    $pdo->exec("USE `$dbname`;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL UNIQUE,
        mot_de_passe VARCHAR(255) NOT NULL,
        role ENUM('enseignant', 'etudiant') NOT NULL DEFAULT 'etudiant'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS quiz (
        id INT AUTO_INCREMENT PRIMARY KEY,
        titre VARCHAR(100) NOT NULL UNIQUE,
        description TEXT NOT NULL,
        statut ENUM('Brouillon', 'Publié') NOT NULL DEFAULT 'Brouillon',
        user_id INT NOT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        text TEXT NOT NULL,
        quiz_id INT NOT NULL,
        FOREIGN KEY (quiz_id) REFERENCES quiz(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Maximum 5 réponses par question: à vérifier dans le PHP à l'insertion.
    $pdo->exec("CREATE TABLE IF NOT EXISTS reponses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        text TEXT NOT NULL,
        est_vrai BOOLEAN NOT NULL DEFAULT 0,
        question_id INT NOT NULL,
        FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS tentatives_quiz (
        id INT AUTO_INCREMENT PRIMARY KEY,
        etudiant_id INT NOT NULL,
        quiz_id INT NOT NULL,
        score INT NOT NULL DEFAULT 0,
        total_questions INT NOT NULL DEFAULT 0,
        pourcentage DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        date_soumission DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_etudiant_quiz (etudiant_id, quiz_id),
        FOREIGN KEY (etudiant_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (quiz_id) REFERENCES quiz(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS reponses_etudiants (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tentative_id INT NOT NULL,
        etudiant_id INT NOT NULL,
        quiz_id INT NOT NULL,
        question_id INT NOT NULL,
        reponse_id INT NOT NULL,
        est_correcte BOOLEAN NOT NULL DEFAULT 0,
        UNIQUE KEY uq_tentative_question (tentative_id, question_id),
        FOREIGN KEY (tentative_id) REFERENCES tentatives_quiz(id) ON DELETE CASCADE,
        FOREIGN KEY (etudiant_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (quiz_id) REFERENCES quiz(id) ON DELETE CASCADE,
        FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
        FOREIGN KEY (reponse_id) REFERENCES reponses(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Utilisateurs de départ: nom => rôle (mot de passe = nom + "123")
    $utilisateurs = [
        'Farid'   => 'enseignant',
        'Mohamed' => 'etudiant',
        'Bao'     => 'etudiant',
        'Adam'    => 'etudiant',
        'Elio'    => 'etudiant',
    ];

    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO users (nom, mot_de_passe, role) VALUES (:nom, :mot_de_passe, :role)"
    );
    foreach ($utilisateurs as $nom => $role) {
        $stmt->execute([
            'nom'          => $nom,
            'mot_de_passe' => password_hash($nom . '123', PASSWORD_DEFAULT),
            'role'         => $role,
        ]);
    }

    echo "Base de données prête.";
} catch (PDOException $e) {
    exit('Erreur : ' . $e->getMessage());
}