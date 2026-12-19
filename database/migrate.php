<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/database.php';
if (PHP_SAPI !== 'cli') exit(1);
$db = db();
$db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (nama VARCHAR(100) PRIMARY KEY, hash CHAR(64) NOT NULL, diterapkan_pada DATETIME NOT NULL) ENGINE=InnoDB');
if ((int)query($db, "SELECT GET_LOCK(CONCAT(DATABASE(), ':migrations'), 30)")->fetchColumn() !== 1) throw new RuntimeException('Migrasi sedang berjalan.');
try {
    foreach (glob(__DIR__ . '/migrations/*.sql') as $file) {
        $name = basename($file);
        $sql = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($file));
        $sql = str_replace(["\r\n", "\r"], "\n", $sql);
        $hash = hash('sha256', $sql);
        $legacyHash = hash('sha256', str_replace("\n", "\r\n", $sql));
        // Windows PowerShell 5 appended CRLF to the last line of the initial migrations.
        $legacyFinalHash = hash('sha256', preg_replace('/\n$/', "\r\n", $sql));
        $applied = row($db, 'SELECT hash FROM schema_migrations WHERE nama=?', [$name]);
        if ($applied) {
            if (!in_array($applied['hash'], [$hash, $legacyHash, $legacyFinalHash], true)) throw new RuntimeException("Migrasi berubah: $name");
            continue;
        }
        foreach (explode(';', $sql) as $statement) {
            if (trim($statement) !== '') $db->exec($statement);
        }
        insert($db, 'schema_migrations', ['nama'=>$name,'hash'=>$hash,'diterapkan_pada'=>date('Y-m-d H:i:s')]);
        echo "Applied $name\n";
    }
} finally {
    $db->query("SELECT RELEASE_LOCK(CONCAT(DATABASE(), ':migrations'))");
}
