<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    $id = (int) ($_POST['id'] ?? 0);
    $pdo->prepare("UPDATE students SET statut = 'archive' WHERE student_id = ?")->execute([$id]);
    header('Location: liste.php?archive=1');
    exit;
}
header('Location: liste.php');