<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

$pdo = getDb();
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

function formatUserPayload(array $u): array
{
    return [
        'id'            => (int)$u['id_пользователя'],
        'role'          => $u['роль'],
        'org_id'        => $u['id_организации'] !== null ? (int)$u['id_организации'] : null,
        'org_name'      => $u['организация_наименование'],
        'org_desc'      => $u['организация_описание'] ?? '',
        'dept_name'     => $u['отдел_наименование'],
        'pos_name'      => $u['должность_наименование'],
        'fio'           => $u['фио'],
        'login'         => $u['логин'],
        'email'         => $u['email'],
        'consent_given' => (bool)(int)$u['согласие_на_обработку_пдн'],
    ];
}

if ($action === 'me' && $method === 'GET') {
    $user = getCurrentUser($pdo);
    jsonResponse(['ok' => true, 'user' => $user ? formatUserPayload($user) : null]);
}

if ($action === 'login' && $method === 'POST') {
    $data = getJsonInput();
    $login = trim((string)($data['login'] ?? ''));
    $password = (string)($data['password'] ?? '');

    if ($login === '' || $password === '') {
        jsonError('Введите логин и пароль');
    }

    $stmt = $pdo->prepare("
        SELECT u.*, o.активна AS организация_активна
        FROM Пользователи u
        LEFT JOIN Организации o ON o.id_организации = u.id_организации
        WHERE u.логин = ?
    ");
    $stmt->execute([$login]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($password, $row['хеш_пароля'])) {
        jsonError('Неверный логин или пароль', 401);
    }

    if (!(int)$row['активен']) {
        jsonError('Учётная запись заблокирована администратором', 403);
    }

    if ($row['id_организации'] !== null && !(int)$row['организация_активна']) {
        jsonError('Организация заблокирована администратором платформы', 403);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$row['id_пользователя'];

    $user = getCurrentUser($pdo);
    jsonResponse(['ok' => true, 'user' => formatUserPayload($user)]);
}

if ($action === 'register' && $method === 'POST') {
    $data = getJsonInput();
    $orgName = trim((string)($data['org_name'] ?? ''));
    $orgDesc = trim((string)($data['org_desc'] ?? ''));
    $fio     = trim((string)($data['fio'] ?? ''));
    $login   = trim((string)($data['login'] ?? ''));
    $email   = trim((string)($data['email'] ?? ''));
    $pass    = (string)($data['password'] ?? '');
    $confirm = (string)($data['password_confirm'] ?? '');
    $consent = !empty($data['consent']);

    if ($orgName === '' || $fio === '' || $login === '' || $email === '' || $pass === '') {
        jsonError('Заполните все обязательные поля');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonError('Укажите корректный Email');
    }
    if (strlen($pass) < 6) {
        jsonError('Пароль должен содержать не менее 6 символов');
    }
    if ($pass !== $confirm) {
        jsonError('Пароль и подтверждение пароля не совпадают');
    }
    if (!$consent) {
        jsonError('Необходимо дать согласие на обработку персональных данных');
    }

    $chk = $pdo->prepare("SELECT 1 FROM Пользователи WHERE логин = ? OR email = ?");
    $chk->execute([$login, $email]);
    if ($chk->fetch()) {
        jsonError('Пользователь с таким логином или Email уже существует');
    }

    $pdo->beginTransaction();
    try {
        $stmtOrg = $pdo->prepare("INSERT INTO Организации (наименование, описание) VALUES (?, ?)");
        $stmtOrg->execute([$orgName, $orgDesc !== '' ? $orgDesc : null]);
        $orgId = (int)$pdo->lastInsertId();

        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $stmtUser = $pdo->prepare("
            INSERT INTO Пользователи (роль, id_организации, фио, логин, email, хеш_пароля, согласие_на_обработку_пдн, активен)
            VALUES (N'hr', ?, ?, ?, ?, ?, 1, 1)
        ");
        $stmtUser->execute([$orgId, $fio, $login, $email, $hash]);
        $userId = (int)$pdo->lastInsertId();

        logAudit($pdo, $orgId, $userId, 'Регистрация организации и HR-специалиста', 'Зарегистрирована организация «' . $orgName . '» и добавлен HR-специалист ' . $fio);
        $pdo->commit();

        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;

        $user = getCurrentUser($pdo);
        jsonResponse(['ok' => true, 'user' => formatUserPayload($user)]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonError('Ошибка при регистрации: ' . $e->getMessage(), 500);
    }
}

if ($action === 'accept_consent' && $method === 'POST') {
    $user = requireAuth($pdo, ['employee']);
    $stmt = $pdo->prepare("UPDATE Пользователи SET согласие_на_обработку_пдн = 1 WHERE id_пользователя = ?");
    $stmt->execute([(int)$user['id_пользователя']]);
    logAudit($pdo, (int)$user['id_организации'], (int)$user['id_пользователя'], 'Согласие на обработку ПДн', 'Сотрудник подтвердил согласие при первом входе');
    jsonResponse(['ok' => true]);
}

if ($action === 'logout' && $method === 'POST') {
    $_SESSION = [];
    session_destroy();
    jsonResponse(['ok' => true]);
}

jsonError('Неизвестное действие', 404);
