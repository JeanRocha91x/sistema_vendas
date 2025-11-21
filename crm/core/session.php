<?php

// Se a sessão já estiver ativa, não faz nada
if (session_status() === PHP_SESSION_ACTIVE) {
    return;
}

// Caminho personalizado para salvar sessões
$session_dir = __DIR__ . '/../sessions_custom';

// Criar a pasta se não existir
if (!is_dir($session_dir)) {
    mkdir($session_dir, 0777, true);
}

// Somente aplicar ini_set ANTES de iniciar sessão
ini_set('session.save_path', $session_dir);
ini_set('session.gc_probability', 1);
ini_set('session.gc_divisor', 1);
ini_set('session.gc_maxlifetime', 86400);

// Agora sim, iniciar sessão somente se ainda não estiver iniciada
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
