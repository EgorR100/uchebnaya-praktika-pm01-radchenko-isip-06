<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

$pdo = getDb();
$admin = requireAuth($pdo, ['admin']);
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($action === 'stats' && $method === 'GET') {
    $stats = [
        'organizations' => (int)$pdo->query("SELECT COUNT(*) FROM Организации")->fetchColumn(),
        'users'         => (int)$pdo->query("SELECT COUNT(*) FROM Пользователи")->fetchColumn(),
        'courses'       => (int)$pdo->query("SELECT COUNT(*) FROM Курсы")->fetchColumn(),
        'passed_tests'  => (int)$pdo->query("SELECT COUNT(*) FROM Попытки_тестирования WHERE сдан = 1")->fetchColumn(),
        'competencies'  => (int)$pdo->query("SELECT COUNT(*) FROM Компетенции")->fetchColumn(),
    ];
    jsonResponse(['ok' => true, 'stats' => $stats]);
}

if ($action === 'orgs' && $method === 'GET') {
    $stmt = $pdo->query("
        SELECT
            o.id_организации,
            o.наименование,
            o.описание,
            FORMAT(o.дата_регистрации, 'dd.MM.yyyy') AS дата_регистрации,
            (SELECT TOP 1 u.email FROM Пользователи u WHERE u.id_организации = o.id_организации AND u.роль = N'hr' ORDER BY u.id_пользователя) AS hr_email,
            (SELECT COUNT(*) FROM Пользователи u WHERE u.id_организации = o.id_организации AND u.роль = N'employee') AS количество_сотрудников,
            (SELECT COUNT(*) FROM Курсы k WHERE k.id_организации = o.id_организации) AS количество_курсов,
            o.активна
        FROM Организации o
        ORDER BY o.дата_регистрации DESC
    ");
    jsonResponse(['ok' => true, 'items' => $stmt->fetchAll()]);
}

if ($action === 'toggle_org' && $method === 'POST') {
    $data = getJsonInput();
    $id = (int)($data['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT активна, наименование FROM Организации WHERE id_организации = ?");
    $stmt->execute([$id]);
    $org = $stmt->fetch();
    if (!$org) {
        jsonError('Организация не найдена', 404);
    }
    $next = (int)$org['активна'] ? 0 : 1;
    $pdo->prepare("UPDATE Организации SET активна = ? WHERE id_организации = ?")->execute([$next, $id]);
    logAudit($pdo, null, (int)$admin['id_пользователя'], $next ? 'Разблокировка организации' : 'Блокировка организации', 'Организация «' . $org['наименование'] . '»');
    jsonResponse(['ok' => true, 'active' => (bool)$next]);
}

if ($action === 'users' && $method === 'GET') {
    $stmt = $pdo->query("
        SELECT
            u.id_пользователя,
            u.фио,
            u.email,
            o.наименование AS организация,
            u.роль,
            u.активен
        FROM Пользователи u
        LEFT JOIN Организации o ON o.id_организации = u.id_организации
        WHERE u.роль <> N'admin'
        ORDER BY u.id_пользователя DESC
    ");
    jsonResponse(['ok' => true, 'items' => $stmt->fetchAll()]);
}

if ($action === 'toggle_user' && $method === 'POST') {
    $data = getJsonInput();
    $id = (int)($data['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT активен, фио, id_организации FROM Пользователи WHERE id_пользователя = ? AND роль <> N'admin'");
    $stmt->execute([$id]);
    $u = $stmt->fetch();
    if (!$u) {
        jsonError('Пользователь не найден', 404);
    }
    $next = (int)$u['активен'] ? 0 : 1;
    $pdo->prepare("UPDATE Пользователи SET активен = ? WHERE id_пользователя = ?")->execute([$next, $id]);
    logAudit($pdo, null, (int)$admin['id_пользователя'], $next ? 'Разблокировка пользователя' : 'Блокировка пользователя', 'Пользователь ' . $u['фио']);
    jsonResponse(['ok' => true, 'active' => (bool)$next]);
}

if ($action === 'audit' && $method === 'GET') {
    $stmt = $pdo->query("
        SELECT TOP 200
            FORMAT(a.дата_время, 'dd.MM.yyyy HH:mm') AS дата_время,
            o.наименование AS организация,
            u.фио AS пользователь,
            a.тип_события,
            a.детали
        FROM Журнал_действий a
        LEFT JOIN Организации o ON o.id_организации = a.id_организации
        LEFT JOIN Пользователи u ON u.id_пользователя = a.id_пользователя
        ORDER BY a.дата_время DESC, a.id_записи DESC
    ");
    jsonResponse(['ok' => true, 'items' => $stmt->fetchAll()]);
}

jsonError('Неизвестное действие', 404);
