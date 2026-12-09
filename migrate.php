<?php
/**
 * Database Migration Script
 *
 * Usage:
 *   php migrate.php
 */
require_once __DIR__ . '/models/Database.php';

$cfg = Database::getConfig();
$host = $cfg['host'];
$port = $cfg['port'];
$dbname = $cfg['dbname'];
$user = $cfg['user'];
$pass = $cfg['pass'];

echo "=== Running Database Migrations ===\n";
echo "Target Database: $dbname@$host:$port (User: $user)\n\n";

$migrationsDir = __DIR__ . '/migrations';
if (!is_dir($migrationsDir)) {
    echo "Error: migrations directory not found at $migrationsDir\n";
    exit(1);
}

$files = glob($migrationsDir . '/*.sql');
sort($files);

if (empty($files)) {
    echo "No migration files found.\n";
    exit(0);
}

if (extension_loaded('pdo_pgsql')) {
    try {
        $dsn = Database::buildDsn($cfg);
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        foreach ($files as $file) {
            $filename = basename($file);
            echo "Running migration: $filename ... ";
            $sql = file_get_contents($file);
            $pdo->exec($sql);
            echo "[OK]\n";
        }

        echo "\nAll migrations completed successfully!\n";
    } catch (PDOException $e) {
        echo "[ERROR] Migration failed: " . $e->getMessage() . "\n";
        exit(1);
    }
} else {
    echo "Note: PHP pdo_pgsql extension not loaded. Attempting fallback execution...\n";
    $success = true;
    foreach ($files as $file) {
        $filename = basename($file);
        echo "Running migration: $filename ... ";
        $cmd = sprintf(
            'PGPASSWORD=%s psql -h %s -p %s -U %s -d %s -f %s 2>&1',
            escapeshellarg($pass),
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($user),
            escapeshellarg($dbname),
            escapeshellarg($file)
        );
        exec($cmd, $out, $ret);
        if ($ret === 0) {
            echo "[OK]\n";
        } else {
            echo "[ERROR]\n";
            echo implode("\n", $out) . "\n";
            $success = false;
            break;
        }
    }
    if ($success) {
        echo "\nAll migrations completed successfully!\n";
    }
}
