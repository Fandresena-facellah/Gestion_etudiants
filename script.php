<?php
require_once 'config/database.php';

$pdo->exec("
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL
    );
");

$name = 'Fandresena';
$email = 'fandresena@gmail.com';
$password = password_hash('12345', PASSWORD_DEFAULT);

// Vide les anciens comptes de test et insère le bon compte avec mot de passe chiffré
$pdo->exec("DELETE FROM users");
$stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
$stmt->execute([$name, $email, $password]);

echo "✅ Compte prêt : $email / 12345 — <a href='index.php'>Se connecter</a>";