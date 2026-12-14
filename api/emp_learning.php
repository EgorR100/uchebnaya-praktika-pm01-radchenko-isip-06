<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

$pdo = getDb();
$emp = requireAuth($pdo, ['employee']);
$userId = (int)$emp['id_пользователя'];
$orgId = (int)$emp['id_организации'];
$action = $_GET['action'] ?? 'list';
$method = $_SERVER['REQUEST_METHOD'];

if ($action === 'list' && $method === 'GET') {
    $stmt = $pdo->prepare("
        SELECT
            a.id_назначения,
            a.id_курса,
            k.наименование AS курс,
            c.наименование AS компетенция,
            k.присваиваемый_уровень,
            a.статус,
            k.порог_прохождения,
            a.лучший_результат,
            a.теория_изучена,
            a.использовано_попыток,
            k.макс_попыток
        FROM Назначения_курсов a
        INNER JOIN Курсы k ON k.id_курса = a.id_курса
        INNER JOIN Компетенции c ON c.id_компетенции = k.id_компетенции
        WHERE a.id_сотрудника = ?
        ORDER BY a.дата_назначения DESC, a.id_назначения DESC
    ");
    $stmt->execute([$userId]);
    jsonResponse(['ok' => true, 'items' => $stmt->fetchAll()]);
}

if ($action === 'theory' && $method === 'GET') {
    $assignId = (int)($_GET['assignment_id'] ?? 0);
    $stmt = $pdo->prepare("
        SELECT
            a.id_назначения,
            a.статус,
            a.теория_изучена,
            a.лучший_результат,
            a.использовано_попыток,
            k.наименование AS курс,
            k.текст_теории,
            k.порог_прохождения,
            k.макс_попыток,
            c.наименование AS компетенция
        FROM Назначения_курсов a
        INNER JOIN Курсы k ON k.id_курса = a.id_курса
        INNER JOIN Компетенции c ON c.id_компетенции = k.id_компетенции
        WHERE a.id_назначения = ? AND a.id_сотрудника = ?
    ");
    $stmt->execute([$assignId, $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonError('Назначение не найдено', 404);
    }

    if (!(int)$row['теория_изучена']) {
        $pdo->prepare("UPDATE Назначения_курсов SET теория_изучена = 1 WHERE id_назначения = ?")->execute([$assignId]);
        $row['теория_изучена'] = 1;
    }

    jsonResponse(['ok' => true, 'item' => $row]);
}

if ($action === 'quiz' && $method === 'GET') {
    $assignId = (int)($_GET['assignment_id'] ?? 0);
    $stmt = $pdo->prepare("
        SELECT
            a.id_назначения,
            a.id_курса,
            a.статус,
            a.теория_изучена,
            a.использовано_попыток,
            k.наименование AS курс,
            k.порог_прохождения,
            k.макс_попыток
        FROM Назначения_курсов a
        INNER JOIN Курсы k ON k.id_курса = a.id_курса
        WHERE a.id_назначения = ? AND a.id_сотрудника = ?
    ");
    $stmt->execute([$assignId, $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonError('Назначение не найдено', 404);
    }
    if (!(int)$row['теория_изучена']) {
        jsonError('Изучите теорию перед прохождением тестирования');
    }
    if ($row['статус'] === 'passed') {
        jsonError('Тестирование уже пройдено');
    }
    if ($row['макс_попыток'] !== null && (int)$row['использовано_попыток'] >= (int)$row['макс_попыток']) {
        jsonError('Попытки закончились');
    }

    $stmtQ = $pdo->prepare("SELECT id_вопроса, текст_вопроса FROM Вопросы WHERE id_курса = ? ORDER BY порядок_сортировки, id_вопроса");
    $stmtQ->execute([(int)$row['id_курса']]);
    $stmtO = $pdo->prepare("SELECT id_варианта, текст_варианта FROM Варианты_ответов WHERE id_вопроса = ? ORDER BY id_варианта");

    $questions = [];
    foreach ($stmtQ->fetchAll() as $q) {
        $stmtO->execute([(int)$q['id_вопроса']]);
        $questions[] = [
            'id'      => (int)$q['id_вопроса'],
            'text'    => $q['текст_вопроса'],
            'options' => array_map(fn($o) => ['id' => (int)$o['id_варианта'], 'text' => $o['текст_варианта']], $stmtO->fetchAll()),
        ];
    }

    jsonResponse(['ok' => true, 'assignment' => $row, 'questions' => $questions]);
}

if ($action === 'submit_quiz' && $method === 'POST') {
    $data = getJsonInput();
    $assignId = (int)($data['assignment_id'] ?? 0);
    $answers  = is_array($data['answers'] ?? null) ? $data['answers'] : [];

    $stmt = $pdo->prepare("
        SELECT
            a.id_назначения,
            a.id_курса,
            a.статус,
            a.теория_изучена,
            a.лучший_результат,
            a.использовано_попыток,
            k.id_компетенции,
            k.присваиваемый_уровень,
            k.наименование AS курс,
            k.порог_прохождения,
            k.макс_попыток,
            c.наименование AS компетенция
        FROM Назначения_курсов a
        INNER JOIN Курсы k ON k.id_курса = a.id_курса
        INNER JOIN Компетенции c ON c.id_компетенции = k.id_компетенции
        WHERE a.id_назначения = ? AND a.id_сотрудника = ?
    ");
    $stmt->execute([$assignId, $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonError('Назначение не найдено', 404);
    }
    if (!(int)$row['теория_изучена']) {
        jsonError('Изучите теорию перед прохождением тестирования');
    }
    if ($row['статус'] === 'passed') {
        jsonError('Тестирование уже пройдено');
    }
    if ($row['макс_попыток'] !== null && (int)$row['использовано_попыток'] >= (int)$row['макс_попыток']) {
        jsonError('Попытки закончились');
    }

    $stmtCorrect = $pdo->prepare("
        SELECT q.id_вопроса, o.id_варианта
        FROM Вопросы q
        INNER JOIN Варианты_ответов o ON o.id_вопроса = q.id_вопроса AND o.верный = 1
        WHERE q.id_курса = ?
    ");
    $stmtCorrect->execute([(int)$row['id_курса']]);
    $correctMap = [];
    foreach ($stmtCorrect->fetchAll() as $cr) {
        $correctMap[(int)$cr['id_вопроса']] = (int)$cr['id_варианта'];
    }

    $total = count($correctMap);
    if ($total === 0) {
        jsonError('В курсе отсутствуют вопросы с правильными ответами', 500);
    }

    $correctCount = 0;
    foreach ($correctMap as $qId => $correctOptId) {
        if (isset($answers[(string)$qId]) && (int)$answers[(string)$qId] === $correctOptId) {
            $correctCount++;
        } elseif (isset($answers[$qId]) && (int)$answers[$qId] === $correctOptId) {
            $correctCount++;
        }
    }

    $scorePct = (int)round(($correctCount / $total) * 100);
    $threshold = (int)$row['порог_прохождения'];
    $isPassed = $scorePct >= $threshold;
    $newAttemptsUsed = (int)$row['использовано_попыток'] + 1;
    $bestScore = $row['лучший_результат'] === null ? $scorePct : max((int)$row['лучший_результат'], $scorePct);
    $maxAtt = $row['макс_попыток'] !== null ? (int)$row['макс_попыток'] : null;

    if ($isPassed) {
        $newStatus = 'passed';
    } elseif ($maxAtt !== null && $newAttemptsUsed >= $maxAtt) {
        $newStatus = 'failed';
    } else {
        $newStatus = 'in_progress';
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare("
            INSERT INTO Попытки_тестирования (id_назначения, верных_ответов, всего_вопросов, процент_результата, сдан)
            VALUES (?, ?, ?, ?, ?)
        ")->execute([$assignId, $correctCount, $total, $scorePct, $isPassed ? 1 : 0]);

        $pdo->prepare("
            UPDATE Назначения_курсов
            SET статус = ?, лучший_результат = ?, использовано_попыток = ?
            WHERE id_назначения = ?
        ")->execute([$newStatus, $bestScore, $newAttemptsUsed, $assignId]);

        if ($isPassed) {
            $compId = (int)$row['id_компетенции'];
            $targetLvl = (int)$row['присваиваемый_уровень'];

            $chk = $pdo->prepare("SELECT текущий_уровень FROM Компетенции_сотрудников WHERE id_пользователя = ? AND id_компетенции = ?");
            $chk->execute([$userId, $compId]);
            $existing = $chk->fetch();

            if ($existing) {
                $newLvl = max((int)$existing['текущий_уровень'], $targetLvl);
                $pdo->prepare("
                    UPDATE Компетенции_сотрудников
                    SET текущий_уровень = ?, дата_подтверждения = SYSDATETIME()
                    WHERE id_пользователя = ? AND id_компетенции = ?
                ")->execute([$newLvl, $userId, $compId]);
            } else {
                $pdo->prepare("
                    INSERT INTO Компетенции_сотрудников (id_пользователя, id_компетенции, текущий_уровень)
                    VALUES (?, ?, ?)
                ")->execute([$userId, $compId, $targetLvl]);
            }

            logAudit($pdo, $orgId, $userId, 'Сдача теста', 'Курс «' . $row['курс'] . '» пройден (' . $scorePct . '%)');
        } else {
            logAudit($pdo, $orgId, $userId, 'Попытка тестирования', 'Курс «' . $row['курс'] . '»: ' . $scorePct . '% (порог ' . $threshold . '%)');
        }

        $pdo->commit();

        jsonResponse([
            'ok'             => true,
            'course_title'   => $row['курс'],
            'competency'     => $row['компетенция'],
            'target_level'   => levelToText((int)$row['присваиваемый_уровень']),
            'correct'        => $correctCount,
            'total'          => $total,
            'score_percent'  => $scorePct,
            'threshold'      => $threshold,
            'passed'         => $isPassed,
            'status'         => $newStatus,
            'attempts_left'  => $maxAtt === null ? null : max(0, $maxAtt - $newAttemptsUsed),
            'assignment_id'  => $assignId,
        ]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonError('Ошибка сохранения результата теста: ' . $e->getMessage(), 500);
    }
}

jsonError('Неизвестное действие', 404);
