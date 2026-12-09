<?php
/**
 * Database Connection Manager (Singleton)
 * Connects to PostgreSQL using PDO.
 * Supports both DATABASE_URL (Render / Heroku / Neon / Supabase) and discrete DB_* / POSTGRES_* vars.
 */
require_once __DIR__ . '/../config/EnvLoader.php';

class Database {
    private static ?PDO $instance = null;

    /**
     * Resolve database connection parameters from DATABASE_URL or discrete env variables.
     */
    public static function getConfig(): array {
        EnvLoader::load();

        $databaseUrl = EnvLoader::get('DATABASE_URL', '');
        if ($databaseUrl !== '') {
            $parts = parse_url($databaseUrl);
            if (is_array($parts) && !empty($parts['host'])) {
                $query = [];
                if (!empty($parts['query'])) {
                    parse_str($parts['query'], $query);
                }

                return [
                    'host' => $parts['host'],
                    'port' => (string)($parts['port'] ?? 5432),
                    'dbname' => isset($parts['path']) ? ltrim($parts['path'], '/') : 'alumni_db',
                    'user' => isset($parts['user']) ? urldecode($parts['user']) : 'alumni_user',
                    'pass' => isset($parts['pass']) ? urldecode($parts['pass']) : '',
                    'sslmode' => $query['sslmode'] ?? '',
                ];
            }
        }

        // Host 'db' inside docker network, or 'localhost'/'127.0.0.1' on host
        $host = EnvLoader::get('DB_HOST', 'db');
        $port = EnvLoader::get('DB_PORT', '5432');
        $dbname = EnvLoader::get('POSTGRES_DB', '') ?: EnvLoader::get('DB_NAME', 'alumni_db');
        $user = EnvLoader::get('POSTGRES_USER', '') ?: EnvLoader::get('DB_USER', 'alumni_user');
        $pass = EnvLoader::get('POSTGRES_PASSWORD', '') ?: EnvLoader::get('DB_PASSWORD', 'alumni_password');
        $sslmode = EnvLoader::get('DB_SSLMODE', '');

        return [
            'host' => $host,
            'port' => $port,
            'dbname' => $dbname,
            'user' => $user,
            'pass' => $pass,
            'sslmode' => $sslmode,
        ];
    }

    /**
     * Build PDO DSN string from config.
     */
    public static function buildDsn(array $cfg): string {
        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $cfg['host'], $cfg['port'], $cfg['dbname']);
        if (!empty($cfg['sslmode'])) {
            $dsn .= ';sslmode=' . $cfg['sslmode'];
        }
        return $dsn;
    }

    public static function getConnection(): ?PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }

        if (!extension_loaded('pdo_pgsql')) {
            return null;
        }

        $cfg = self::getConfig();

        try {
            $dsn = self::buildDsn($cfg);
            self::$instance = new PDO($dsn, $cfg['user'], $cfg['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 5,
            ]);
            return self::$instance;
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            return null;
        }
    }
}
