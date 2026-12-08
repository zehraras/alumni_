<?php
/**
 * Shared Environment Loader
 * Loads key=value pairs from .env once without overriding container env vars unless requested.
 */
class EnvLoader {
    private static bool $loaded = false;

    public static function load(?string $envFile = null): void {
        if (self::$loaded) {
            return;
        }

        $path = $envFile ?? (__DIR__ . '/../.env');
        if (!file_exists($path)) {
            self::$loaded = true;
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (is_array($lines)) {
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                if (!str_contains($line, '=')) {
                    continue;
                }

                [$key, $val] = explode('=', $line, 2);
                $key = trim($key);
                $val = trim($val);
                // Strip optional surrounding quotes
                if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                    (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
                    $val = substr($val, 1, -1);
                }

                if ($key !== '' && getenv($key) === false) {
                    putenv("$key=$val");
                    $_ENV[$key] = $val;
                }
            }
        }

        self::$loaded = true;
    }

    public static function get(string $key, string $default = ''): string {
        self::load();
        $val = getenv($key);
        if ($val === false || $val === '') {
            $val = $_ENV[$key] ?? '';
        }
        return ($val !== '') ? (string)$val : $default;
    }
}
