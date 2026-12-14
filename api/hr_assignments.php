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
            a.id_назначения,
            u.фио AS сотрудник,
            k.наименование AS курс,
            a.статус,
            a.лучший_результат,
            a.использовано_попыток,
            k.макс_попыток
        FROM Назначения_курсов a
        INNER JOIN Пользователи u ON u.id_пользователя = a.id_сотрудника
        INNER JOIN Курсы k ON k.id_курса = a.id_курса
        WHERE k.id_организации = ?
        ORDER BY a.дата_назначения DESC, a.id_назначения DESC
    ");
    $stmt->execute([$orgId]);
    jsonResponse(['ok' => true, 'items' => $stmt->fetchAll()]);
}

if ($method === 'POST' && $action === 'reassign') {
    $data = getJsonInput();
    $id = (int)($data['id'] ?? 0);

    $infoStmt = $pdo->prepare("
        SELECT k.наименование AS курс, u.фио AS сотрудник
        FROM Назначения_курсов a
        INNER JOIN Курсы k ON k.id_курса = a.id_курса
        INNER JOIN Пользователи u ON u.id_пользователя = a.id_сотрудника
        WHERE a.id_назначения = ? AND k.id_организации = ?
    ");
    $infoStmt->execute([$id, $orgId]);
    $info = $infoStmt->fetch();
    if (!$info) {
        jsonError('Назначение не найдено', 404);
    }

    $stmt = $pdo->prepare("
        UPDATE a
        SET a.статус = N'assigned', a.теория_изучена = 0, a.лучший_результат = NULL, a.использовано_попыток = 0, a.дата_назначения = SYSDATETIME()
        FROM Назначения_курсов a
        INNER JOIN Курсы k ON k.id_курса = a.id_курса
        WHERE a.id_назначения = ? AND k.id_организации = ?
    ");
    $stmt->execute([$id, $orgId]);
    logAudit($pdo, $orgId, (int)$hr['id_пользователя'], 'Повторное назначение', 'Курс «' . $info['курс'] . '» назначен заново сотруднику ' . $info['сотрудник']);
    jsonResponse(['ok' => true]);
}

if ($method === 'POST') {
    $data = getJsonInput();
    $empId = (int)($data['employee_id'] ?? 0);
    $courseId = (int)($data['course_id'] ?? 0);

    if ($empId <= 0 || $courseId <= 0) {
        jsonError('Выберите сотрудника и курс');
    }

    $empStmt = $pdo->prepare("SELECT фио FROM Пользователи WHERE id_пользователя = ? AND id_организации = ? AND роль = N'employee'");
    $empStmt->execute([$empId, $orgId]);
    $empRow = $empStmt->fetch();

    $courseStmt = $pdo->prepare("SELECT наименование FROM Курсы WHERE id_курса = ? AND id_организации = ?");
    $courseStmt->execute([$courseId, $orgId]);
    $courseRow = $courseStmt->fetch();

    if (!$empRow || !$courseRow) {
        jsonError('Сотрудник или курс не найдены', 404);
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO Назначения_курсов (id_курса, id_сотрудника, id_назначившего)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$courseId, $empId, (int)$hr['id_пользователя']]);
        logAudit($pdo, $orgId, (int)$hr['id_пользователя'], 'Назначение курса', 'Назначен курс «' . $courseRow['наименование'] . '» сотруднику ' . $empRow['фио']);
        jsonResponse(['ok' => true]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            jsonError('Этот курс уже назначен выбранному сотруднику');
        }
        jsonError('Ошибка назначения: ' . $e->getMessage(), 500);
    }
}

if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);

    $infoStmt = $pdo->prepare("
        SELECT k.наименование AS курс, u.фио AS сотрудник
        FROM Назначения_курсов a
        INNER JOIN Курсы k ON k.id_курса = a.id_курса
        INNER JOIN Пользователи u ON u.id_пользователя = a.id_сотрудника
        WHERE a.id_назначения = ? AND k.id_организации = ?
    ");
    $infoStmt->execute([$id, $orgId]);
    $info = $infoStmt->fetch();

    $stmt = $pdo->prepare("
        DELETE a
        FROM Назначения_курсов a
        INNER JOIN Курсы k ON k.id_курса = a.id_курса
        WHERE a.id_назначения = ? AND k.id_организации = ?
    ");
    $stmt->execute([$id, $orgId]);

    if ($info) {
        logAudit($pdo, $orgId, (int)$hr['id_пользователя'], 'Отмена назначения', 'Отменено назначение курса «' . $info['курс'] . '» для сотрудника ' . $info['сотрудник']);
    }
    jsonResponse(['ok' => true]);
}

jsonError('Метод не поддерживается', 405);
