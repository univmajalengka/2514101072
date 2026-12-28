<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    set_flash('error', 'Metode tidak diizinkan', 'Penghapusan data hanya boleh melalui tombol konfirmasi hapus.');
    header('Location: index.php');
    exit;
}

if (!verify_csrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
    http_response_code(403);
    set_flash('error', 'Token keamanan tidak valid', 'Muat ulang halaman lalu ulangi penghapusan data.');
    header('Location: index.php?status=gagal');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    set_flash('error', 'ID tidak valid', 'Data calon siswa yang akan dihapus tidak dikenali.');
    header('Location: index.php?status=gagal');
    exit;
}

if ($db === null) {
    set_flash('error', 'Database tidak terhubung', 'Data gagal dihapus karena koneksi MySQL tidak tersedia.');
    header('Location: index.php?status=gagal');
    exit;
}

try {
    $sql = 'DELETE FROM calon_siswa WHERE id = ?';
    $stmt = mysqli_prepare($db, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $deleted = mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    if ($deleted) {
        set_flash('success', 'Data dihapus', 'Data calon siswa telah dihapus dari database.');
        header('Location: index.php?status=dihapus');
        exit;
    }

    set_flash('warn', 'Data tidak ditemukan', 'Data calon siswa tersebut mungkin sudah dihapus sebelumnya.');
    header('Location: index.php');
    exit;
} catch (mysqli_sql_exception $exception) {
    set_flash('error', 'Gagal menghapus data', 'Terjadi kesalahan saat menghapus data dari tabel calon_siswa.');
    header('Location: index.php?status=gagal');
    exit;
}
