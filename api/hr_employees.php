<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

$pdo = getDb();
$hr = requireAuth($pdo, ['hr']);
$orgId = (int)$hr['id_организации'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    $stmt = $pdo->prepare("
        SELECT
            u.id_пользователя,
            u.фио,
            u.логин,
            u.email,
            p.id_отдела,
            u.id_должности,
            d.наименование AS отдел,
            p.наименование AS должность
        FROM Пользователи u
        LEFT JOIN Должности p ON p.id_должности = u.id_должности
        LEFT JOIN Отделы d ON d.id_отдела = p.id_отдела
        WHERE u.id_организации = ? AND u.роль = N'employee'
        ORDER BY u.id_пользователя DESC
    ");
    $stmt->execute([$orgId]);
    jsonResponse(['ok' => true, 'items' => $stmt->fetchAll()]);
}

if ($method === 'POST' && $action === 'reset_password') {
    $data = getJsonInput();
    $id = (int)($data['id'] ?? 0);
    if ($id <= 0) {
        jsonError('Не указан сотрудник');
    }

    $stmt = $pdo->prepare("SELECT фио, логин FROM Пользователи WHERE id_пользователя = ? AND id_организации = ? AND роль = N'employee'");
    $stmt->execute([$id, $orgId]);
    $emp = $stmt->fetch();
    if (!$emp) {
        jsonError('Сотрудник не найден', 404);
    }

    $tempPwd = generateTempPassword(8);
    $hash = password_hash($tempPwd, PASSWORD_BCRYPT);
    $pdo->prepare("UPDATE Пользователи SET хеш_пароля = ? WHERE id_пользователя = ?")->execute([$hash, $id]);
    logAudit($pdo, $orgId, (int)$hr['id_пользователя'], 'Сброс пароля', 'Сброшен пароль сотрудника ' . $emp['фио']);

    jsonResponse([
        'ok'       => true,
        'fio'      => $emp['фио'],
        'login'    => $emp['логин'],
        'password' => $tempPwd,
    ]);
}

if ($method === 'POST') {
    $data  = getJsonInput();
    $id    = (int)($data['id'] ?? 0);
    $fio   = trim((string)($data['fio'] ?? ''));
    $login = trim((string)($data['login'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $posId = !empty($data['position_id']) ? (int)$data['position_id'] : null;

    if ($fio === '' || $login === '' || $email === '') {
        jsonError('Заполните ФИО, логин и Email сотрудника');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonError('Укажите корректный Email');
    }

    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE Пользователи
                SET фио = ?, логин = ?, email = ?, id_должности = ?
                WHERE id_пользователя = ? AND id_организации = ? AND роль = N'employee'
            ");
            $stmt->execute([$fio, $login, $email, $posId, $id, $orgId]);
            logAudit($pdo, $orgId, (int)$hr['id_пользователя'], 'Изменение сотрудника', 'Обновлены данные сотрудника ' . $fio);
            jsonResponse(['ok' => true]);
        } else {
            $tempPwd = generateTempPassword(8);
            $hash = password_hash($tempPwd, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("
                INSERT INTO Пользователи (роль, id_организации, id_должности, фио, логин, email, хеш_пароля, согласие_на_обработку_пдн, активен)
                VALUES (N'employee', ?, ?, ?, ?, ?, ?, 0, 1)
            ");
            $stmt->execute([$orgId, $posId, $fio, $login, $email, $hash]);
            logAudit($pdo, $orgId, (int)$hr['id_пользователя'], 'Добавление сотрудника', 'Добавлен сотрудник ' . $fio);
            jsonResponse([
                'ok'       => true,
                'fio'      => $fio,
                'login'    => $login,
                'password' => $tempPwd,
            ]);
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            jsonError('Пользователь с таким логином или Email уже существует');
        }
        jsonError('Ошибка сохранения сотрудника: ' . $e->getMessage(), 500);
    }
}

if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonError('Некорректный идентификатор');
    }

    $infoStmt = $pdo->prepare("SELECT фио FROM Пользователи WHERE id_пользователя = ? AND id_организации = ? AND роль = N'employee'");
    $infoStmt->execute([$id, $orgId]);
    $empFio = $infoStmt->fetchColumn();

    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE Журнал_действий SET id_пользователя = NULL WHERE id_пользователя = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM Пользователи WHERE id_пользователя = ? AND id_организации = ? AND роль = N'employee'")->execute([$id, $orgId]);
        if ($empFio !== false) {
            logAudit($pdo, $orgId, (int)$hr['id_пользователя'], 'Удаление сотрудника', 'Удалён сотрудник ' . $empFio);
        }
        $pdo->commit();
        jsonResponse(['ok' => true]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonError('Ошибка удаления сотрудника: ' . $e->getMessage(), 500);
    }
}

jsonError('Метод не поддерживается', 405);
