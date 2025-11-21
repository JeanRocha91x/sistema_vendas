<?php
require 'config/auth.php';
require 'config/conexao.php';

$userId = $_SESSION['user_id'];

$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = $_GET['action'] ?? '';

if ($id <= 0 || !in_array($action, ['done','undo'], true)) {
    header('Location: tasks.php');
    exit;
}

// verifica se a tarefa existe
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
$stmt->execute([$id]);
$t = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$t) {
    header('Location: tasks.php');
    exit;
}

// aqui você poderia colocar regra: só quem criou ou o atribuído pode mexer

if ($action === 'done') {
    $up = $pdo->prepare("UPDATE tasks SET done = 1, completed_at = NOW() WHERE id = ?");
    $up->execute([$id]);
} else {
    $up = $pdo->prepare("UPDATE tasks SET done = 0, completed_at = NULL WHERE id = ?");
    $up->execute([$id]);
}

header('Location: tasks.php');
exit;
