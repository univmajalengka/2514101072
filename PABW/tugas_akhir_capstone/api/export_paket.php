<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$dbErr = null;
$pdo = get_db($dbErr);
if (!$pdo) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo $dbErr ?: 'Database tidak tersedia.';
    exit;
}

$rows = $pdo->query(
    'SELECT id, nama_paket, kategori, harga_weekday, harga_weekend, min_pengunjung, durasi, status, deskripsi, fasilitas
     FROM paket_wisata
     ORDER BY urutan ASC, id ASC'
)->fetchAll();

$filename = 'paket-wisata-ocean-dream-' . date('Ymd') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'wb');
if ($out === false) {
    exit;
}

// UTF-8 BOM ensures Indonesian Excel displays characters cleanly.
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, [
    'ID',
    'Nama Paket',
    'Kategori',
    'Harga Weekday (IDR)',
    'Harga Weekend (IDR)',
    'Min Pengunjung',
    'Durasi',
    'Status',
    'Deskripsi',
    'Fasilitas',
], ',', '"', '');

foreach ($rows as $row) {
    fputcsv($out, [
        $row['id'],
        $row['nama_paket'],
        $row['kategori'],
        $row['harga_weekday'],
        $row['harga_weekend'],
        $row['min_pengunjung'],
        $row['durasi'],
        $row['status'],
        $row['deskripsi'],
        str_replace(["\r\n", "\r", "\n"], ' | ', (string) $row['fasilitas']),
    ], ',', '"', '');
}

fclose($out);
