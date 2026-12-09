<?php
/**
 * Container Startup Bootstrap
 * Automatically executes pending SQL migrations and initial seeding on fresh cloud databases (e.g., Render PostgreSQL).
 */
require_once __DIR__ . '/models/Database.php';
require_once __DIR__ . '/seeders/DatabaseSeeder.php';

echo "[Bootstrap] Checking database connection...\n";

$pdo = null;
for ($attempt = 1; $attempt <= 10; $attempt++) {
    $pdo = Database::getConnection();
    if ($pdo !== null) {
        break;
    }
    echo "[Bootstrap] Waiting for PostgreSQL (attempt {$attempt}/10)...\n";
    sleep(1);
}

if ($pdo === null) {
    echo "[Bootstrap] PostgreSQL unavailable — continuing with JSON fallback.\n";
    exit(0);
}

// 1. Run idempotent SQL migrations
$migrations = glob(__DIR__ . '/migrations/*.sql');
sort($migrations);
foreach ($migrations as $file) {
    $name = basename($file);
    try {
        $sql = file_get_contents($file);
        if ($sql !== false && trim($sql) !== '') {
            $pdo->exec($sql);
        }
        echo "[Bootstrap] Migration OK: {$name}\n";
    } catch (Throwable $e) {
        echo "[Bootstrap] Migration warning ({$name}): " . $e->getMessage() . "\n";
    }
}

// 2. Seed initial data only when users table is empty
try {
    $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count === 0) {
        echo "[Bootstrap] Empty database detected. Running initial seeders...\n";
        $seeder = new DatabaseSeeder($pdo);
        $seeder->run();
    } else {
        echo "[Bootstrap] Database already contains {$count} users; skipping seed.\n";
    }
} catch (Throwable $e) {
    echo "[Bootstrap] Seed check warning: " . $e->getMessage() . "\n";
}
