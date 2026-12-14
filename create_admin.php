<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Доступ запрещён: скрипт запускается только из командной строки (CLI).');
}

require_once __DIR__ . '/config/db.php';

$login    = trim((string)($argv[1] ?? ''));
$email    = trim((string)($argv[2] ?? ''));
$password = (string)($argv[3] ?? '');
$fio      = trim((string)($argv[4] ?? 'Системный администратор'));

if ($login === '' || $email === '' || $password === '') {
    fwrite(STDERR, "Использование:\n  php create_admin.php <логин> <email> <пароль> [\"ФИО\"]\n\nПример:\n  php create_admin.php admin admin@plusnavyk.ru Admin123 \"Системный администратор\"\n");
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Ошибка: указан некорректный Email.\n");
    exit(1);
}

if (strlen($password) < 6) {
    fwrite(STDERR, "Ошибка: пароль должен содержать не менее 6 символов.\n");
    exit(1);
}

try {
    $pdo = getDb();

    $chk = $pdo->prepare("SELECT 1 FROM Пользователи WHERE логин = ? OR email = ?");
    $chk->execute([$login, $email]);
    if ($chk->fetchColumn()) {
        fwrite(STDERR, "Ошибка: пользователь с таким логином или Email уже существует.\n");
        exit(1);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("
        INSERT INTO Пользователи (роль, id_организации, id_должности, фио, логин, email, хеш_пароля, согласие_на_обработку_пдн, активен)
        VALUES (N'admin', NULL, NULL, ?, ?, ?, ?, 1, 1)
    ");
    $stmt->execute([$fio, $login, $email, $hash]);

    fwrite(STDOUT, "Учётная запись администратора платформы успешно создана!\n");
    fwrite(STDOUT, "  ФИО:   {$fio}\n");
    fwrite(STDOUT, "  Логин: {$login}\n");
    fwrite(STDOUT, "  Email: {$email}\n");
} catch (Throwable $e) {
    fwrite(STDERR, "Ошибка БД: " . $e->getMessage() . "\n");
    exit(1);
}
