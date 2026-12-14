<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

$pdo = getDb();
$hr = requireAuth($pdo, ['hr']);
$orgId = (int)$hr['id_организации'];
$userId = (int)$hr['id_пользователя'];
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($action === 'update_org' && $method === 'POST') {
    $data = getJsonInput();
    $name = trim((string)($data['name'] ?? ''));
    $desc = trim((string)($data['description'] ?? ''));
    if ($name === '') {
        jsonError('Введите наименование организации');
    }
    $stmt = $pdo->prepare("UPDATE Организации SET наименование = ?, описание = ? WHERE id_организации = ?");
    $stmt->execute([$name, $desc !== '' ? $desc : null, $orgId]);
    logAudit($pdo, $orgId, $userId, 'Изменение организации', 'Обновлён профиль организации «' . $name . '»');
    jsonResponse(['ok' => true]);
}

if ($action === 'delete_org' && $method === 'POST') {
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM Курсы WHERE id_организации = ?")->execute([$orgId]);
        $pdo->prepare("
            UPDATE Журнал_действий
            SET id_пользователя = NULL
            WHERE id_пользователя IN (SELECT id_пользователя FROM Пользователи WHERE id_организации = ?)
        ")->execute([$orgId]);
        $pdo->prepare("DELETE FROM Пользователи WHERE id_организации = ?")->execute([$orgId]);
        $pdo->prepare("DELETE FROM Организации WHERE id_организации = ?")->execute([$orgId]);
        $pdo->commit();

        $_SESSION = [];
        session_destroy();
        jsonResponse(['ok' => true]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonError('Ошибка удаления организации: ' . $e->getMessage(), 500);
    }
}

if ($action === 'update_profile' && $method === 'POST') {
    $data    = getJsonInput();
    $fio     = trim((string)($data['fio'] ?? ''));
    $login   = trim((string)($data['login'] ?? ''));
    $email   = trim((string)($data['email'] ?? ''));
    $pass    = (string)($data['password'] ?? '');
    $confirm = (string)($data['password_confirm'] ?? '');

    if ($fio === '' || $login === '' || $email === '') {
        jsonError('Заполните ФИО, логин и Email');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonError('Укажите корректный Email');
    }
    if ($pass !== '') {
        if (strlen($pass) < 6) {
            jsonError('Новый пароль должен содержать не менее 6 символов');
        }
        if ($pass !== $confirm) {
            jsonError('Новый пароль и подтверждение не совпадают');
        }
    }

    try {
        if ($pass !== '') {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE Пользователи SET фио = ?, логин = ?, email = ?, хеш_пароля = ? WHERE id_пользователя = ?");
            $stmt->execute([$fio, $login, $email, $hash, $userId]);
        } else {
            $stmt = $pdo->prepare("UPDATE Пользователи SET фио = ?, логин = ?, email = ? WHERE id_пользователя = ?");
            $stmt->execute([$fio, $login, $email, $userId]);
        }
        jsonResponse(['ok' => true]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            jsonError('Логин или Email уже заняты другим пользователем');
        }
        jsonError('Ошибка сохранения профиля: ' . $e->getMessage(), 500);
    }
}

jsonError('Неизвестное действие', 404);
