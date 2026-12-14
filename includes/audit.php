<?php
declare(strict_types=1);

function logAudit(PDO $pdo, ?int $orgId, ?int $userId, string $eventType, string $details = ''): void
{
    $stmt = $pdo->prepare("
        INSERT INTO Журнал_действий (id_организации, id_пользователя, тип_события, детали)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$orgId, $userId, $eventType, $details !== '' ? $details : null]);
}
