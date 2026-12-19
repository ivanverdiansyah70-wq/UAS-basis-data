<?php
declare(strict_types=1);

function config(string $key, string $default = ''): string {
    static $file = null;
    if ($file === null) {
        $path = dirname(__DIR__) . '/.env';
        $file = is_file($path) ? (parse_ini_file($path, false, INI_SCANNER_RAW) ?: []) : [];
    }
    $value = getenv($key);
    return $value !== false ? $value : (string)($file[$key] ?? $default);
}

date_default_timezone_set('Asia/Jakarta');

function db(): PDO {
    static $pdo;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            config('DB_HOST', '127.0.0.1'), config('DB_PORT', '3306'), config('DB_NAME', 'roda_uas_dev'));
        $pdo = new PDO($dsn, config('DB_USER', 'roda'), config('DB_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}

function query(PDO $db, string $sql, array $params = []): PDOStatement {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
function rows(PDO $db, string $sql, array $params = []): array {
    return query($db, $sql, $params)->fetchAll();
}
function row(PDO $db, string $sql, array $params = []): ?array {
    return query($db, $sql, $params)->fetch() ?: null;
}
function insert(PDO $db, string $table, array $values): int {
    $fields = implode(',', array_keys($values));
    $marks = implode(',', array_fill(0, count($values), '?'));
    query($db, "INSERT INTO $table ($fields) VALUES ($marks)", array_values($values));
    return (int)$db->lastInsertId();
}
function update(PDO $db, string $table, int $id, array $values): void {
    $fields = implode(',', array_map(fn($key) => "$key=?", array_keys($values)));
    query($db, "UPDATE $table SET $fields WHERE id=?", [...array_values($values), $id]);
}
function atomic(PDO $db, callable $operation): mixed {
    $db->beginTransaction();
    try {
        $result = $operation();
        $db->commit();
        return $result;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
