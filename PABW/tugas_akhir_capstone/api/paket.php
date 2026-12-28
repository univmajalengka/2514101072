<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

header('Content-Type: application/json; charset=utf-8');

$dbErr = null;
$pdo = get_db($dbErr);
if (!$pdo) {
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'error' => $dbErr ?: 'Database tidak tersedia.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$kategori = trim((string) ($_GET['kategori'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));

$sql = 'SELECT * FROM paket_wisata WHERE status = "aktif"';
$params = [];

if ($kategori !== '' && strtolower($kategori) !== 'semua') {
    $sql .= ' AND kategori = ?';
    $params[] = $kategori;
}

if ($q !== '') {
    $sql .= ' AND (nama_paket LIKE ? OR kategori LIKE ? OR deskripsi LIKE ? OR fasilitas LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql .= ' ORDER BY urutan ASC, id ASC';

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $data = array_map(static function (array $row): array {
        $img = safe_image_path((string) $row['gambar']);
        [$w, $h] = image_dimensions($img);
        return [
            'id' => (int) $row['id'],
            'nama_paket' => $row['nama_paket'],
            'kategori' => $row['kategori'],
            'deskripsi' => $row['deskripsi'],
            'fasilitas_list' => parse_facilities((string) $row['fasilitas']),
            'harga_weekday' => (int) $row['harga_weekday'],
            'harga_weekend' => (int) $row['harga_weekend'],
            'min_pengunjung' => (int) $row['min_pengunjung'],
            'durasi' => $row['durasi'],
            'gambar' => $img,
            'img_width' => $w,
            'img_height' => $h,
            'is_unggulan' => (int) $row['is_unggulan'],
        ];
    }, $rows);

    echo json_encode([
        'ok' => true,
        'count' => count($data),
        'data' => $data,
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Gagal membaca data paket dari database.',
    ], JSON_UNESCAPED_UNICODE);
}
