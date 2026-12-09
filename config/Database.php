<?php
// Connexion PDO uniquement. La création des tables est dans setup.php.

$host     = 'localhost';
$username = 'root';
$password = '';
$dbname   = 'Quiz';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Connexion impossible à la base de données.');
}