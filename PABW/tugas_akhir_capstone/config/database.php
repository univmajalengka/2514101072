<?php
declare(strict_types=1);

// Load optional server-specific production overrides when deployed to shared hosting.
$prodConfig = __DIR__ . '/database.prod.php';
$hostHeader = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$isLocalHost = $hostHeader === '' || str_starts_with($hostHeader, 'localhost') || str_starts_with($hostHeader, '127.0.0.1');

if (!$isLocalHost && is_file($prodConfig)) {
    require_once $prodConfig;
}

// Default XAMPP MySQL configuration; override via database.prod.php or environment variables.
if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('ODS_DB_HOST') ?: '127.0.0.1');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', getenv('ODS_DB_PORT') ?: '3306');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('ODS_DB_NAME') ?: 'ocean_dream_db');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('ODS_DB_USER') ?: 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('ODS_DB_PASS') !== false ? (string) getenv('ODS_DB_PASS') : '');
}

/**
 * Returns a shared PDO instance or null when MySQL is unreachable or uninitialized.
 * Stores the human-readable error message in $errorOut for resilient UI rendering.
 */
function get_db(?string &$errorOut = null): ?PDO
{
    static $pdo = null;
    static $lastError = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if ($lastError !== null) {
        $errorOut = $lastError;
        return null;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        $code = (int) $e->getCode();
        if ($code === 1049) {
            $lastError = 'Database "' . DB_NAME . '" belum ditemukan di MySQL XAMPP. Jalankan Inisialisasi Database atau impor file database/ocean_dream_db.sql melalui phpMyAdmin.';
        } elseif ($code === 2002 || $code === 1045) {
            $lastError = 'Tidak dapat terhubung ke server MySQL XAMPP. Pastikan modul MySQL sudah berjalan di XAMPP Control Panel dan konfigurasi di config/database.php sesuai.';
        } else {
            $lastError = 'Koneksi database gagal (' . $e->getMessage() . ').';
        }
        $errorOut = $lastError;
        return null;
    }
}

function get_server_pdo(?string &$errorOut = null): ?PDO
{
    $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
    try {
        return new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        $errorOut = 'Gagal terhubung ke layanan MySQL XAMPP: ' . $e->getMessage();
        return null;
    }
}
