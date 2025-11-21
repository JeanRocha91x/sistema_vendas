<?php
function addLog(PDO $pdo, int $userId, string $action, ?int $vehicleId, string $description = ''): void
{
    $stmt = $pdo->prepare("
        INSERT INTO logs (user_id, action, vehicle_id, description)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $action, $vehicleId, $description]);
}
