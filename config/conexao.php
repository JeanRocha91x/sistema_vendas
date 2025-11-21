<?php
$host = 'localhost';
$db   = 'xxxxxxxxxxx';       // AJUSTE SEU NOME DE BANCO AQUI
$user = 'xxxxxxxxxxx';   // AJUSTE SEU USUÁRIO AQUI
$pass = 'xxxxxxxxxxx';       // AJUSTE SUA SENHA AQUI

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, $options);
} catch (PDOException $e) {
    die('Erro na conexão com o banco de dados.');
}
