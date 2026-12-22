<?php
/**
 * Konfigurasi koneksi database PDO untuk XAMPP (MySQL / MariaDB).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/env.php';

load_env_file(__DIR__ . '/../.env');

if (!function_exists('db_env')) {
    /**
     * Mengambil nilai environment variable dengan fallback default.
     */
    function db_env(string $key, string $default, bool $allowEmpty = false): string
    {
        $val = getenv($key);
        if ($val === false) {
            return $default;
        }
        if (!$allowEmpty && trim($val) === '') {
            return $default;
        }
        return $val;
    }
}

if (!defined('DB_HOST')) {
    define('DB_HOST', db_env('DB_HOST', '127.0.0.1'));
}
if (!defined('DB_PORT')) {
    define('DB_PORT', db_env('DB_PORT', '3307'));
}
if (!defined('DB_NAME')) {
    define('DB_NAME', db_env('DB_NAME', 'coplan_mmtctv'));
}
if (!defined('DB_USER')) {
    define('DB_USER', db_env('DB_USER', 'root'));
}
if (!defined('DB_PASS')) {
    define('DB_PASS', db_env('DB_PASS', '', true));
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', db_env('DB_CHARSET', 'utf8mb4'));
}

/**
 * Mengembalikan instance PDO tunggal (singleton).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}
