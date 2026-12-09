<?php
/**
 * Database Seeder Runner Script
 *
 * Usage:
 *   php seed.php
 */
require_once __DIR__ . '/models/Database.php';
require_once __DIR__ . '/seeders/DatabaseSeeder.php';

$cfg = Database::getConfig();
$host = $cfg['host'];
$port = $cfg['port'];
$dbname = $cfg['dbname'];
$user = $cfg['user'];
$pass = $cfg['pass'];

echo "=== Seeding Database ===\n";
echo "Target Database: $dbname@$host:$port (User: $user)\n\n";

if (extension_loaded('pdo_pgsql')) {
    try {
        $dsn = Database::buildDsn($cfg);
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $seeder = new DatabaseSeeder($pdo);
        $seeder->run();
    } catch (PDOException $e) {
        echo "[ERROR] Seeding failed: " . $e->getMessage() . "\n";
        exit(1);
    }
} else {
    echo "Note: PHP pdo_pgsql extension not loaded in current CLI environment.\n";
    echo "Generating seed SQL and applying via Docker/psql...\n";
    $seeder = new DatabaseSeeder();
    $sql = $seeder->toSql();
    $tmpSql = __DIR__ . '/seeders/seed.sql';
    file_put_contents($tmpSql, $sql);

    $cmd = sprintf(
        'docker exec -i alumni_postgres psql -U %s -d %s < %s 2>&1',
        escapeshellarg($user),
        escapeshellarg($dbname),
        escapeshellarg($tmpSql)
    );
    exec($cmd, $out, $ret);
    if ($ret === 0) {
        echo implode("\n", $out) . "\n";
        echo "Database seeding completed successfully via Docker!\n";
    } else {
        echo "[ERROR] Docker execution failed: " . implode("\n", $out) . "\n";
        echo "You can manually execute: ./seed.sh\n";
    }
}
