<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

function jsonResponse(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonError(string $message, int $statusCode = 400): void
{
    jsonResponse(['ok' => false, 'error' => $message], $statusCode);
}

function getJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function getCurrentUser(PDO $pdo): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT
            u.id_пользователя,
            u.роль,
            u.id_организации,
            p.id_отдела,
            u.id_должности,
            u.фио,
            u.логин,
            u.email,
            u.согласие_на_обработку_пдн,
            u.активен,
            o.наименование AS организация_наименование,
            o.описание AS организация_описание,
            o.активна AS организация_активна,
            d.наименование AS отдел_наименование,
            p.наименование AS должность_наименование
        FROM Пользователи u
        LEFT JOIN Организации o ON o.id_организации = u.id_организации
        LEFT JOIN Должности p ON p.id_должности = u.id_должности
        LEFT JOIN Отделы d ON d.id_отдела = p.id_отдела
        WHERE u.id_пользователя = ?
    ");
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || !(int)$user['активен']) {
        session_destroy();
        return null;
    }

    if ($user['id_организации'] !== null && !(int)$user['организация_активна']) {
        session_destroy();
        return null;
    }

    return $user;
}

function requireAuth(PDO $pdo, ?array $allowedRoles = null): array
{
    $user = getCurrentUser($pdo);
    if (!$user) {
        jsonError('Требуется авторизация', 401);
    }
    if ($allowedRoles !== null && !in_array($user['роль'], $allowedRoles, true)) {
        jsonError('Недостаточно прав для выполнения действия', 403);
    }
    return $user;
}

function generateTempPassword(int $length = 8): string
{
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $max = strlen($chars) - 1;
    $pwd = '';
    for ($i = 0; $i < $length; $i++) {
        $pwd .= $chars[random_int(0, $max)];
    }
    return $pwd;
}

function levelToText(int $level): string
{
    return match ($level) {
        1 => 'Начальный',
        2 => 'Средний',
        3 => 'Высокий',
        default => 'Не подтверждён',
    };
}
