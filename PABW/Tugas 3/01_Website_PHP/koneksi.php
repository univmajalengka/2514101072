<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$server = getenv('DB_HOST') !== false ? (string) getenv('DB_HOST') : 'localhost';
$user = getenv('DB_USER') !== false ? (string) getenv('DB_USER') : 'root';
$password = getenv('DB_PASSWORD') !== false ? (string) getenv('DB_PASSWORD') : '';
$nama_database = getenv('DB_NAME') !== false ? (string) getenv('DB_NAME') : 'pendaftaran_siswa';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$db = null;
$db_error = null;

try {
    $db = mysqli_connect($server, $user, $password, $nama_database);
    mysqli_set_charset($db, 'utf8mb4');
} catch (mysqli_sql_exception $exception) {
    // Keep the exception message for diagnostic UI without exposing credentials.
    $db_error = $exception->getMessage();
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool
{
    if ($token === null || empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash(string $type, string $title, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'title' => $title,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function allowed_jenis_kelamin(): array
{
    return ['laki-laki', 'perempuan'];
}

function allowed_agama(): array
{
    return ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Budha', 'Konghucu'];
}

function format_jenis_kelamin(string $value): string
{
    if ($value === 'laki-laki') {
        return 'Laki-laki';
    }
    if ($value === 'perempuan') {
        return 'Perempuan';
    }
    return ucfirst($value);
}

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}
