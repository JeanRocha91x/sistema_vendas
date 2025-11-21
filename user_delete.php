<?php
require __DIR__ . '/crm/core/session.php';
require 'config/auth.php';
require 'config/conexao.php';

$id = $_GET['id'] ?? 0;

// Impedir excluir a si mesmo
if ($id == $_SESSION['user_id']) {
    die("Erro: você não pode excluir seu próprio usuário.");
}

// Impedir excluir administradores
$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$id]);
$role = $stmt->fetchColumn();

if ($role === 'admin') {
    die("Erro: usuários administradores não podem ser excluídos.");
}

// Excluir definitivamente
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$id]);

header("Location: users.php");
exit;
