<?php
require __DIR__ . '/crm/core/session.php';
require 'config/conexao.php';

$novaSenha = 'Admin@123';
$hash = password_hash($novaSenha, PASSWORD_DEFAULT);

$pdo->exec("UPDATE users SET password = '$hash' WHERE role = 'admin' LIMIT 1");

echo "<h3>Senha resetada com sucesso!</h3>";
echo "Use agora:<br>";
echo "Senha: <b>$novaSenha</b>";
