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
        'found' => false,
        'error' => $dbErr ?: 'Database tidak tersedia.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$kode = strtoupper(trim((string) ($_GET['kode'] ?? '')));
if ($kode === '' || !preg_match('/^[A-Z0-9-]{4,32}$/', $kode)) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'found' => false,
        'error' => 'Format kode booking tidak valid. Contoh: ODS-20261228-AB12.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare(
        'SELECT kode_booking, nama_paket_snapshot, nama_pengunjung, tanggal_kunjungan, tipe_hari, jumlah_pengunjung, harga_satuan, total_harga, status, created_at
         FROM reservasi
         WHERE kode_booking = ?
         LIMIT 1'
    );
    $stmt->execute([$kode]);
    $row = $stmt->fetch();

    if (!$row) {
        echo json_encode([
            'ok' => true,
            'found' => false,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $meta = reservation_status_meta((string) $row['status']);
    $row['status_label'] = $meta['label'];
    $row['status_class'] = $meta['class'];

    echo json_encode([
        'ok' => true,
        'found' => true,
        'data' => $row,
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'found' => false,
        'error' => 'Terjadi kesalahan saat mencari data reservasi.',
    ], JSON_UNESCAPED_UNICODE);
}
