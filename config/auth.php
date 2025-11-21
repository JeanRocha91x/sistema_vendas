<?php
require __DIR__ . '/../crm/core/session.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
