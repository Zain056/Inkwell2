<?php
/**
 * Database.php — v4.0
 * Supports: .env file (local/shared hosting) AND
 *           system environment variables (Vercel, Railway, Render, Clever Cloud).
 * Supports: MySQL (default) and PostgreSQL (DB_DRIVER=pgsql for Supabase).
 */
class Database {
    private static $connection = null;

    public static function getConnection() {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $envPath = __DIR__ . '/../.env';

        /* Priority 1: System environment variables (Railway, Vercel, Render, Clever Cloud) */
        $host   = getenv('DB_HOST') ?: null;
        $db     = getenv('DB_NAME') ?: null;
        $user   = getenv('DB_USER') ?: null;
        $pass   = getenv('DB_PASS') ?: null;
        $port   = getenv('DB_PORT') ?: null;
        $driver = getenv('DB_DRIVER') ?: null;

        /* Priority 2: .env file (local XAMPP or shared hosting) */
        if (!$host && file_exists($envPath)) {
            $env    = parse_ini_file($envPath);
            $host   = $env['DB_HOST']   ?? 'localhost';
            $db     = $env['DB_NAME']   ?? '';
            $user   = $env['DB_USER']   ?? 'root';
            $pass   = $env['DB_PASS']   ?? '';
            $port   = $env['DB_PORT']   ?? null;
            $driver = $env['DB_DRIVER'] ?? null;
        }

        if (!$host || !$db) {
            http_response_code(500);
            die('<h2 style="font-family:sans-serif;color:#c00">Database not configured.</h2>'
              . '<p style="font-family:sans-serif">Set DB_HOST, DB_NAME, DB_USER, DB_PASS in <code>.env</code> or as environment variables.</p>');
        }

        /* Build DSN */
        $driver = strtolower($driver ?? 'mysql');

        if ($driver === 'pgsql') {
            /* PostgreSQL (Supabase) */
            $port = $port ?: '5432';
            $dsn  = "pgsql:host={$host};port={$port};dbname={$db};sslmode=require";
        } else {
            /* MySQL (XAMPP, Railway, Clever Cloud) */
            $port = $port ?: '3306';
            $dsn  = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
        }

        try {
            self::$connection = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_PERSISTENT         => true,   // connection pooling
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            /* Never expose credentials — log internally if needed */
            error_log('[Inkwell DB Error] ' . $e->getMessage());
            die('<h2 style="font-family:sans-serif;color:#c00">Cannot connect to database.</h2>'
              . '<p style="font-family:sans-serif">Check your credentials in <code>.env</code> or your hosting dashboard.</p>');
        }

        return self::$connection;
    }
}
?>
