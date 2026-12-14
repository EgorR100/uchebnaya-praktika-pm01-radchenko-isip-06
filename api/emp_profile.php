<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

$pdo = getDb();
$emp = requireAuth($pdo, ['employee']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Метод не поддерживается', 405);
}

$data    = getJsonInput();
$pass    = (string)($data['password'] ?? '');
$confirm = (string)($data['password_confirm'] ?? '');

if (strlen($pass) < 6) {
    jsonError('Новый пароль должен содержать не менее 6 символов');
}
if ($pass !== $confirm) {
    jsonError('Пароль и подтверждение пароля не совпадают');
}

$hash = password_hash($pass, PASSWORD_BCRYPT);
$pdo->prepare("UPDATE Пользователи SET хеш_пароля = ? WHERE id_пользователя = ?")->execute([$hash, (int)$emp['id_пользователя']]);
logAudit($pdo, (int)$emp['id_организации'], (int)$emp['id_пользователя'], 'Смена пароля', 'Сотрудник изменил пароль учётной записи');

jsonResponse(['ok' => true]);
