<?php
require __DIR__ . '/crm/core/session.php';

if (!isset($_SESSION['contador'])) {
    $_SESSION['contador'] = 1;
} else {
    $_SESSION['contador']++;
}

echo "<pre>";
echo "Contador da sess«ªo:\n";
print_r($_SESSION);
