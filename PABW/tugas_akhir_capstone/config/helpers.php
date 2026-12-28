<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_rupiah(int $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function csrf_token(): string
{
    if (empty($_SESSION['ods_csrf_token'])) {
        $_SESSION['ods_csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['ods_csrf_token'];
}

function verify_csrf(?string $token): bool
{
    $stored = $_SESSION['ods_csrf_token'] ?? '';
    return is_string($token) && $stored !== '' && hash_equals($stored, $token);
}

function set_flash(string $type, string $message): void
{
    $_SESSION['ods_flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['ods_flash']) || !is_array($_SESSION['ods_flash'])) {
        return null;
    }
    $flash = $_SESSION['ods_flash'];
    unset($_SESSION['ods_flash']);
    return $flash;
}

function slugify(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'paket-' . bin2hex(random_bytes(3));
}

function parse_facilities(string $raw): array
{
    $lines = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];
    $clean = [];
    foreach ($lines as $line) {
        $item = trim($line);
        if ($item !== '') {
            $clean[] = $item;
        }
    }
    return $clean;
}

function detect_day_type(string $dateYmd): string
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $dateYmd);
    if (!$dt || $dt->format('Y-m-d') !== $dateYmd) {
        return 'weekday';
    }
    $dayOfWeek = (int) $dt->format('N');
    return ($dayOfWeek >= 6) ? 'weekend' : 'weekday';
}

function generate_booking_code(): string
{
    return 'ODS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
}

function stock_images(): array
{
    return [
        'images/gambar-01.jpg' => [
            'label' => 'Gerbang Samudra Ancol',
            'alt' => 'Gerbang masuk utama Ocean Dream Samudra Ancol',
            'width' => 900,
            'height' => 1200,
        ],
        'images/gambar-02.jpg' => [
            'label' => 'Pertunjukan Lumba-lumba',
            'alt' => 'Lumba-lumba melompat di kolam pertunjukan Ocean Dream Samudra',
            'width' => 675,
            'height' => 1200,
        ],
        'images/gambar-03.jpg' => [
            'label' => 'Area Penguin',
            'alt' => 'Penguin berenang dan berdiri di kolam kaca Ocean Dream Samudra',
            'width' => 636,
            'height' => 1200,
        ],
        'images/gambar-04.jpg' => [
            'label' => 'Area Akuarium Besar',
            'alt' => 'Pengunjung mengamati ikan laut di depan akuarium besar',
            'width' => 675,
            'height' => 1200,
        ],
        'images/gambar-05.jpg' => [
            'label' => 'Suvenir Satwa Laut',
            'alt' => 'Deretan boneka hiu dan satwa laut di toko suvenir Samudra',
            'width' => 675,
            'height' => 1200,
        ],
        'images/gambar-06.jpg' => [
            'label' => 'Atraksi Lumba-lumba',
            'alt' => 'Atraksi lumba-lumba bersama pelatih di arena utama',
            'width' => 900,
            'height' => 1200,
        ],
    ];
}

function image_dimensions(string $relativePath): array
{
    $stock = stock_images();
    if (isset($stock[$relativePath])) {
        return [$stock[$relativePath]['width'], $stock[$relativePath]['height']];
    }

    $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    if (is_file($fullPath)) {
        $info = @getimagesize($fullPath);
        if (is_array($info) && $info[0] > 0 && $info[1] > 0) {
            return [(int) $info[0], (int) $info[1]];
        }
    }

    return [900, 1200];
}

function safe_image_path(string $path): string
{
    $clean = str_replace('\\', '/', trim($path));
    if (str_starts_with($clean, 'images/') || str_starts_with($clean, 'uploads/')) {
        if (!str_contains($clean, '..')) {
            $full = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
            if (is_file($full)) {
                return $clean;
            }
        }
    }
    return 'images/gambar-03.jpg';
}

/**
 * Validates and moves an uploaded package image into uploads/.
 * Returns relative path on success, or null when no file was uploaded.
 * Populates $errorOut when validation fails.
 */
function handle_image_upload(array $file, ?string &$errorOut = null): ?string
{
    if (!isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        $errorOut = 'Gagal mengunggah gambar (kode kesalahan: ' . (int) $file['error'] . ').';
        return null;
    }

    $maxBytes = 3 * 1024 * 1024;
    if ((int) ($file['size'] ?? 0) > $maxBytes) {
        $errorOut = 'Ukuran gambar terlalu besar. Batas maksimal adalah 3 MB.';
        return null;
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    $mime = false;
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpName);
    } else {
        $imgInfo = @getimagesize($tmpName);
        if (is_array($imgInfo) && isset($imgInfo['mime'])) {
            $mime = $imgInfo['mime'];
        }
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!is_string($mime) || !isset($allowed[$mime])) {
        $errorOut = 'Format file tidak didukung. Unggah gambar berformat JPG, PNG, atau WebP.';
        return null;
    }

    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        $errorOut = 'Folder uploads tidak dapat dibuat di server.';
        return null;
    }

    $filename = 'paket-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $allowed[$mime];
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpName, $destination)) {
        $errorOut = 'File gagal dipindahkan ke folder uploads.';
        return null;
    }

    return 'uploads/' . $filename;
}

function reservation_status_meta(string $status): array
{
    return match ($status) {
        'dikonfirmasi' => ['label' => 'Dikonfirmasi', 'class' => 'badge-active'],
        'selesai' => ['label' => 'Selesai', 'class' => 'badge-neutral'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'badge-danger'],
        default => ['label' => 'Menunggu', 'class' => 'badge-warn'],
    };
}
