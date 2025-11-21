<?php
require 'config/auth.php';
require 'config/conexao.php';

if (empty($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = $_GET['action'] ?? '';

if ($id <= 0 || !in_array($action, ['activate','deactivate'], true)) {
    header('Location: users.php');
    exit;
}

// evitar desativar a si mesmo (opcional, mas recomendado)
if ($id === (int)$_SESSION['user_id'] && $action === 'deactivate') {
    header('Location: users.php');
    exit;
}

$active = $action === 'activate' ? 1 : 0;

$stmt = $pdo->prepare("UPDATE users SET active = ? WHERE id = ?");
$stmt->execute([$active, $id]);

header('Location: users.php');
exit;
