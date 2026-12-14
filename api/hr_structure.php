<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

$pdo = getDb();
$hr = requireAuth($pdo, ['hr']);
$orgId = (int)$hr['id_организации'];
$type = $_GET['type'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmtD = $pdo->prepare("SELECT id_отдела, наименование FROM Отделы WHERE id_организации = ? ORDER BY наименование");
    $stmtD->execute([$orgId]);
    $departments = $stmtD->fetchAll();

    $stmtP = $pdo->prepare("
        SELECT p.id_должности, p.наименование, p.id_отдела, d.наименование AS отдел
        FROM Должности p
        LEFT JOIN Отделы d ON d.id_отдела = p.id_отдела
        WHERE p.id_организации = ?
        ORDER BY p.наименование
    ");
    $stmtP->execute([$orgId]);
    $positions = $stmtP->fetchAll();

    $stmtR = $pdo->prepare("
        SELECT pc.id_должности, pc.id_компетенции, pc.требуемый_уровень, c.наименование AS компетенция
        FROM Компетенции_должностей pc
        INNER JOIN Должности p ON p.id_должности = pc.id_должности
        INNER JOIN Компетенции c ON c.id_компетенции = pc.id_компетенции
        WHERE p.id_организации = ?
    ");
    $stmtR->execute([$orgId]);
    $reqByPos = [];
    foreach ($stmtR->fetchAll() as $r) {
        $reqByPos[(int)$r['id_должности']][] = [
            'competency_id' => (int)$r['id_компетенции'],
            'competency'    => $r['компетенция'],
            'level'         => (int)$r['требуемый_уровень'],
        ];
    }

    $posResult = [];
    foreach ($positions as $p) {
        $pid = (int)$p['id_должности'];
        $posResult[] = [
            'id'            => $pid,
            'name'          => $p['наименование'],
            'department_id' => $p['id_отдела'] !== null ? (int)$p['id_отдела'] : null,
            'department'    => $p['отдел'] ?? '—',
            'requirements'  => $reqByPos[$pid] ?? [],
        ];
    }

    jsonResponse([
        'ok'          => true,
        'departments' => array_map(fn($d) => ['id' => (int)$d['id_отдела'], 'name' => $d['наименование']], $departments),
        'positions'   => $posResult,
    ]);
}

if ($type === 'department') {
    if ($method === 'POST') {
        $data = getJsonInput();
        $id   = (int)($data['id'] ?? 0);
        $name = trim((string)($data['name'] ?? ''));
        if ($name === '') {
            jsonError('Введите наименование отдела');
        }
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE Отделы SET наименование = ? WHERE id_отдела = ? AND id_организации = ?");
                $stmt->execute([$name, $id, $orgId]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO Отделы (id_организации, наименование) VALUES (?, ?)");
                $stmt->execute([$orgId, $name]);
            }
            jsonResponse(['ok' => true]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                jsonError('Отдел с таким наименованием уже существует');
            }
            jsonError('Ошибка сохранения: ' . $e->getMessage(), 500);
        }
    }

    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        $chk = $pdo->prepare("SELECT 1 FROM Должности WHERE id_отдела = ? AND id_организации = ?");
        $chk->execute([$id, $orgId]);
        if ($chk->fetch()) {
            jsonError('Невозможно удалить отдел, пока к нему привязаны должности. Сначала удалите или перенесите должности этого отдела.');
        }
        $pdo->prepare("DELETE FROM Отделы WHERE id_отдела = ? AND id_организации = ?")->execute([$id, $orgId]);
        jsonResponse(['ok' => true]);
    }
}

if ($type === 'position') {
    if ($method === 'POST') {
        $data   = getJsonInput();
        $id     = (int)($data['id'] ?? 0);
        $name   = trim((string)($data['name'] ?? ''));
        $deptId = !empty($data['department_id']) ? (int)$data['department_id'] : null;
        $reqs   = is_array($data['requirements'] ?? null) ? $data['requirements'] : [];

        if ($name === '') {
            jsonError('Введите наименование должности');
        }
        if ($deptId === null || $deptId <= 0) {
            jsonError('Выберите отдел, к которому относится должность');
        }

        $pdo->beginTransaction();
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE Должности SET наименование = ?, id_отдела = ? WHERE id_должности = ? AND id_организации = ?");
                $stmt->execute([$name, $deptId, $id, $orgId]);
                $pdo->prepare("DELETE FROM Компетенции_должностей WHERE id_должности = ?")->execute([$id]);
                $posId = $id;
            } else {
                $stmt = $pdo->prepare("INSERT INTO Должности (id_организации, id_отдела, наименование) VALUES (?, ?, ?)");
                $stmt->execute([$orgId, $deptId, $name]);
                $posId = (int)$pdo->lastInsertId();
            }

            $seen = [];
            $stmtIns = $pdo->prepare("
                INSERT INTO Компетенции_должностей (id_должности, id_компетенции, требуемый_уровень)
                VALUES (?, ?, ?)
            ");
            foreach ($reqs as $r) {
                $cid = (int)($r['competency_id'] ?? 0);
                $lvl = (int)($r['level'] ?? 0);
                if ($cid > 0 && in_array($lvl, [1, 2, 3], true) && !isset($seen[$cid])) {
                    $seen[$cid] = true;
                    $stmtIns->execute([$posId, $cid, $lvl]);
                }
            }

            $pdo->commit();
            jsonResponse(['ok' => true]);
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23000') {
                jsonError('Должность с таким наименованием уже существует');
            }
            jsonError('Ошибка сохранения должности: ' . $e->getMessage(), 500);
        }
    }

    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE Пользователи SET id_должности = NULL WHERE id_должности = ? AND id_организации = ?")->execute([$id, $orgId]);
            $pdo->prepare("DELETE FROM Должности WHERE id_должности = ? AND id_организации = ?")->execute([$id, $orgId]);
            $pdo->commit();
            jsonResponse(['ok' => true]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            jsonError('Ошибка удаления должности: ' . $e->getMessage(), 500);
        }
    }
}

jsonError('Некорректный запрос', 400);
