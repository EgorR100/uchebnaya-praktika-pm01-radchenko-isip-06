<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

$pdo = getDb();
$hr = requireAuth($pdo, ['hr']);
$orgId = (int)$hr['id_организации'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->prepare("
        SELECT id_компетенции, наименование, описание
        FROM Компетенции
        WHERE id_организации = ?
        ORDER BY id_компетенции DESC
    ");
    $stmt->execute([$orgId]);
    jsonResponse(['ok' => true, 'items' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $data = getJsonInput();
    $id   = isset($data['id']) ? (int)$data['id'] : 0;
    $name = trim((string)($data['name'] ?? ''));
    $desc = trim((string)($data['description'] ?? ''));

    if ($name === '') {
        jsonError('Введите наименование компетенции');
    }

    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE Компетенции
                SET наименование = ?, описание = ?
                WHERE id_компетенции = ? AND id_организации = ?
            ");
            $stmt->execute([$name, $desc !== '' ? $desc : null, $id, $orgId]);
            logAudit($pdo, $orgId, (int)$hr['id_пользователя'], 'Изменение компетенции', 'Изменена компетенция «' . $name . '»');
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO Компетенции (id_организации, наименование, описание)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$orgId, $name, $desc !== '' ? $desc : null]);
            logAudit($pdo, $orgId, (int)$hr['id_пользователя'], 'Создание компетенции', 'Добавлена компетенция «' . $name . '»');
        }
        jsonResponse(['ok' => true]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            jsonError('Компетенция с таким наименованием уже существует');
        }
        jsonError('Ошибка сохранения: ' . $e->getMessage(), 500);
    }
}

if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonError('Некорректный идентификатор');
    }
    try {
        $infoStmt = $pdo->prepare("SELECT наименование FROM Компетенции WHERE id_компетенции = ? AND id_организации = ?");
        $infoStmt->execute([$id, $orgId]);
        $compName = $infoStmt->fetchColumn();

        $stmt = $pdo->prepare("DELETE FROM Компетенции WHERE id_компетенции = ? AND id_организации = ?");
        $stmt->execute([$id, $orgId]);
        if ($compName !== false) {
            logAudit($pdo, $orgId, (int)$hr['id_пользователя'], 'Удаление компетенции', 'Удалена компетенция «' . $compName . '»');
        }
        jsonResponse(['ok' => true]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            jsonError('Невозможно удалить компетенцию: она используется в курсах, должностях или профилях сотрудников');
        }
        jsonError('Ошибка удаления: ' . $e->getMessage(), 500);
    }
}

jsonError('Метод не поддерживается', 405);
