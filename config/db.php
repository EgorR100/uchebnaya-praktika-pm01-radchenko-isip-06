<?php
declare(strict_types=1);

define('DB_SERVER', 'localhost');
define('DB_NAME', 'PlusNavykDB');
define('DB_USER', '');
define('DB_PASS', '');
define('DB_TRUST_CERT', true);

function getDb(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'sqlsrv:Server=' . DB_SERVER . ';Database=' . DB_NAME;
    if (DB_TRUST_CERT) {
        $dsn .= ';TrustServerCertificate=1';
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER !== '' ? DB_USER : null, DB_PASS !== '' ? DB_PASS : null, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'    => false,
            'error' => 'Ошибка подключения к базе данных: ' . $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
