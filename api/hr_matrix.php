<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo = getDb();
$hr = requireAuth($pdo, ['hr']);
$orgId = (int)$hr['id_организации'];

$stmtComp = $pdo->prepare("
    SELECT id_компетенции, наименование
    FROM Компетенции
    WHERE id_организации = ?
    ORDER BY id_компетенции
");
$stmtComp->execute([$orgId]);
$competencies = $stmtComp->fetchAll();

$stmtEmp = $pdo->prepare("
    SELECT
        u.id_пользователя,
        u.фио,
        u.id_должности,
        d.наименование AS отдел,
        p.наименование AS должность
    FROM Пользователи u
    LEFT JOIN Должности p ON p.id_должности = u.id_должности
    LEFT JOIN Отделы d ON d.id_отдела = p.id_отдела
    WHERE u.id_организации = ? AND u.роль = N'employee'
    ORDER BY u.фио
");
$stmtEmp->execute([$orgId]);
$employees = $stmtEmp->fetchAll();

$stmtReq = $pdo->prepare("
    SELECT pc.id_должности, pc.id_компетенции, pc.требуемый_уровень
    FROM Компетенции_должностей pc
    INNER JOIN Должности p ON p.id_должности = pc.id_должности
    WHERE p.id_организации = ?
");
$stmtReq->execute([$orgId]);
$reqMap = [];
foreach ($stmtReq->fetchAll() as $r) {
    $reqMap[(int)$r['id_должности']][(int)$r['id_компетенции']] = (int)$r['требуемый_уровень'];
}

$stmtFact = $pdo->prepare("
    SELECT uc.id_пользователя, uc.id_компетенции, uc.текущий_уровень
    FROM Компетенции_сотрудников uc
    INNER JOIN Пользователи u ON u.id_пользователя = uc.id_пользователя
    WHERE u.id_организации = ?
");
$stmtFact->execute([$orgId]);
$factMap = [];
foreach ($stmtFact->fetchAll() as $f) {
    $factMap[(int)$f['id_пользователя']][(int)$f['id_компетенции']] = (int)$f['текущий_уровень'];
}

$rows = [];
foreach ($employees as $e) {
    $uid = (int)$e['id_пользователя'];
    $pid = $e['id_должности'] !== null ? (int)$e['id_должности'] : null;
    $cells = [];
    foreach ($competencies as $c) {
        $cid = (int)$c['id_компетенции'];
        $cells[$cid] = [
            'fact' => $factMap[$uid][$cid] ?? 0,
            'req'  => ($pid !== null && isset($reqMap[$pid][$cid])) ? $reqMap[$pid][$cid] : 0,
        ];
    }
    $rows[] = [
        'id'         => $uid,
        'fio'        => $e['фио'],
        'department' => $e['отдел'] ?? '—',
        'position'   => $e['должность'] ?? '—',
        'cells'      => $cells,
    ];
}

jsonResponse([
    'ok'           => true,
    'competencies' => array_map(fn($c) => ['id' => (int)$c['id_компетенции'], 'name' => $c['наименование']], $competencies),
    'employees'    => $rows,
]);
