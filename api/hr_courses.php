<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/audit.php';

$pdo = getDb();
$hr = requireAuth($pdo, ['hr']);
$orgId = (int)$hr['id_организации'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $courseId = (int)$_GET['id'];
        $stmt = $pdo->prepare("
            SELECT id_курса, id_компетенции, присваиваемый_уровень, наименование, текст_теории, порог_прохождения, макс_попыток
            FROM Курсы
            WHERE id_курса = ? AND id_организации = ?
        ");
        $stmt->execute([$courseId, $orgId]);
        $course = $stmt->fetch();
        if (!$course) {
            jsonError('Курс не найден', 404);
        }

        $stmtQ = $pdo->prepare("SELECT id_вопроса, текст_вопроса, порядок_сортировки FROM Вопросы WHERE id_курса = ? ORDER BY порядок_сортировки, id_вопроса");
        $stmtQ->execute([$courseId]);
        $questions = [];
        $stmtO = $pdo->prepare("SELECT id_варианта, текст_варианта, верный FROM Варианты_ответов WHERE id_вопроса = ? ORDER BY id_варианта");

        foreach ($stmtQ->fetchAll() as $q) {
            $stmtO->execute([(int)$q['id_вопроса']]);
            $opts = array_map(fn($o) => [
                'id'         => (int)$o['id_варианта'],
                'text'       => $o['текст_варианта'],
                'is_correct' => (bool)(int)$o['верный'],
            ], $stmtO->fetchAll());
            $questions[] = [
                'id'      => (int)$q['id_вопроса'],
                'text'    => $q['текст_вопроса'],
                'options' => $opts,
            ];
        }

        jsonResponse(['ok' => true, 'course' => $course, 'questions' => $questions]);
    }

    $stmt = $pdo->prepare("
        SELECT
            k.id_курса,
            k.наименование,
            k.id_компетенции,
            c.наименование AS компетенция,
            k.присваиваемый_уровень,
            k.порог_прохождения,
            k.макс_попыток,
            (SELECT COUNT(*) FROM Вопросы q WHERE q.id_курса = k.id_курса) AS количество_вопросов
        FROM Курсы k
        INNER JOIN Компетенции c ON c.id_компетенции = k.id_компетенции
        WHERE k.id_организации = ?
        ORDER BY k.id_курса DESC
    ");
    $stmt->execute([$orgId]);
    jsonResponse(['ok' => true, 'items' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $data       = getJsonInput();
    $id         = (int)($data['id'] ?? 0);
    $title      = trim((string)($data['title'] ?? ''));
    $compId     = (int)($data['competency_id'] ?? 0);
    $level      = (int)($data['target_level'] ?? 0);
    $theory     = trim((string)($data['theory'] ?? ''));
    $threshold  = (int)($data['pass_threshold'] ?? 80);
    $maxAtt     = ($data['max_attempts'] === null || $data['max_attempts'] === '') ? null : (int)$data['max_attempts'];
    $questions  = is_array($data['questions'] ?? null) ? $data['questions'] : [];

    if ($title === '' || $compId <= 0 || !in_array($level, [1, 2, 3], true) || $theory === '') {
        jsonError('Заполните наименование, компетенцию, уровень и теоретическую часть курса');
    }
    if ($threshold < 1 || $threshold > 100) {
        jsonError('Порог прохождения должен быть от 1 до 100%');
    }
    if ($maxAtt !== null && $maxAtt < 1) {
        jsonError('Количество попыток должно быть не менее 1');
    }
    if (count($questions) === 0) {
        jsonError('Добавьте хотя бы один вопрос в тест');
    }

    foreach ($questions as $idx => $q) {
        $qText = trim((string)($q['text'] ?? ''));
        $opts = is_array($q['options'] ?? null) ? $q['options'] : [];
        if ($qText === '') {
            jsonError('Введите текст для вопроса №' . ($idx + 1));
        }
        $validOpts = array_filter($opts, fn($o) => trim((string)($o['text'] ?? '')) !== '');
        if (count($validOpts) < 2) {
            jsonError('В вопросе №' . ($idx + 1) . ' должно быть минимум 2 варианта ответа');
        }
        $correctCount = count(array_filter($validOpts, fn($o) => !empty($o['is_correct'])));
        if ($correctCount !== 1) {
            jsonError('В вопросе №' . ($idx + 1) . ' должен быть выбран ровно один правильный вариант ответа');
        }
    }

    $pdo->beginTransaction();
    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE Курсы
                SET id_компетенции = ?, присваиваемый_уровень = ?, наименование = ?, текст_теории = ?, порог_прохождения = ?, макс_попыток = ?
                WHERE id_курса = ? AND id_организации = ?
            ");
            $stmt->execute([$compId, $level, $title, $theory, $threshold, $maxAtt, $id, $orgId]);
            $pdo->prepare("DELETE FROM Вопросы WHERE id_курса = ?")->execute([$id]);
            $courseId = $id;
            logAudit($pdo, $orgId, (int)$hr['id_пользователя'], 'Изменение курса', 'Обновлён курс «' . $title . '»');
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO Курсы (id_организации, id_компетенции, присваиваемый_уровень, наименование, текст_теории, порог_прохождения, макс_попыток)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$orgId, $compId, $level, $title, $theory, $threshold, $maxAtt]);
            $courseId = (int)$pdo->lastInsertId();
            logAudit($pdo, $orgId, (int)$hr['id_пользователя'], 'Создание курса', 'Создан курс «' . $title . '»');
        }

        $stmtQ = $pdo->prepare("INSERT INTO Вопросы (id_курса, текст_вопроса, порядок_сортировки) VALUES (?, ?, ?)");
        $stmtO = $pdo->prepare("INSERT INTO Варианты_ответов (id_вопроса, текст_варианта, верный) VALUES (?, ?, ?)");

        foreach ($questions as $idx => $q) {
            $stmtQ->execute([$courseId, trim((string)$q['text']), $idx + 1]);
            $qId = (int)$pdo->lastInsertId();
            foreach ($q['options'] as $opt) {
                $oText = trim((string)($opt['text'] ?? ''));
                if ($oText === '') {
                    continue;
                }
                $stmtO->execute([$qId, $oText, !empty($opt['is_correct']) ? 1 : 0]);
            }
        }

        $pdo->commit();
        jsonResponse(['ok' => true, 'id' => $courseId]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonError('Ошибка сохранения курса: ' . $e->getMessage(), 500);
    }
}

if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    $infoStmt = $pdo->prepare("SELECT наименование FROM Курсы WHERE id_курса = ? AND id_организации = ?");
    $infoStmt->execute([$id, $orgId]);
    $courseTitle = $infoStmt->fetchColumn();

    $stmt = $pdo->prepare("DELETE FROM Курсы WHERE id_курса = ? AND id_организации = ?");
    $stmt->execute([$id, $orgId]);
    if ($courseTitle !== false) {
        logAudit($pdo, $orgId, (int)$hr['id_пользователя'], 'Удаление курса', 'Удалён курс «' . $courseTitle . '»');
    }
    jsonResponse(['ok' => true]);
}

jsonError('Метод не поддерживается', 405);
