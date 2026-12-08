<?php
/**
 * Database Connection Manager (Singleton)
 * Connects to PostgreSQL using PDO
 */
require_once __DIR__ . '/../config/EnvLoader.php';

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): ?PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }

        EnvLoader::load();

        // Host 'db' inside docker network, or 'localhost'/'127.0.0.1' on host
        $host = getenv('DB_HOST') ?: 'db';
        $port = getenv('DB_PORT') ?: '5432';
        $dbname = getenv('POSTGRES_DB') ?: (getenv('DB_NAME') ?: 'alumni_db');
        $user = getenv('POSTGRES_USER') ?: (getenv('DB_USER') ?: 'alumni_user');
        $pass = getenv('POSTGRES_PASSWORD') ?: (getenv('DB_PASSWORD') ?: 'alumni_password');

        if (!extension_loaded('pdo_pgsql')) {
            return null;
        }

        try {
            $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 3
            ]);
            return self::$instance;
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            return null;
        }
    }
}
