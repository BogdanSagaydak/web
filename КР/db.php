<?php
declare(strict_types=1);

$databaseUrl = getenv('DATABASE_URL_POOLED')
    ?: (getenv('DATABASE_URL') ?: '');

if ($databaseUrl !== '') {
    $parts = parse_url($databaseUrl);
    $host = $parts['host'] ?? '127.0.0.1';
    $port = (string)($parts['port'] ?? 5432);
    $dbname = ltrim((string)($parts['path'] ?? '/neondb'), '/');
    $user = isset($parts['user']) ? urldecode($parts['user']) : 'postgres';
    $password = isset($parts['pass']) ? urldecode($parts['pass']) : '';

    parse_str($parts['query'] ?? '', $queryParams);
    $sslmode = $queryParams['sslmode'] ?? 'require';
} else {
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '5432';
    $dbname = getenv('DB_NAME') ?: 'postgres';
    $user = getenv('DB_USER') ?: 'postgres';
    $password = getenv('DB_PASS') ?: 'root';
    $sslmode = getenv('DB_SSLMODE') ?: 'prefer';
}

$dsn = "pgsql:host={$host};port={$port};dbname={$dbname};sslmode={$sslmode}";

try {
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Помилка підключення до БД: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}