<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo = getDb();
$emp = requireAuth($pdo, ['employee']);

$stmt = $pdo->prepare("
    SELECT
        c.наименование AS компетенция,
        c.описание AS описание,
        uc.текущий_уровень,
        FORMAT(uc.дата_подтверждения, 'dd.MM.yyyy') AS дата_подтверждения
    FROM Компетенции_сотрудников uc
    INNER JOIN Компетенции c ON c.id_компетенции = uc.id_компетенции
    WHERE uc.id_пользователя = ?
    ORDER BY uc.дата_подтверждения DESC
");
$stmt->execute([(int)$emp['id_пользователя']]);
jsonResponse(['ok' => true, 'items' => $stmt->fetchAll()]);
