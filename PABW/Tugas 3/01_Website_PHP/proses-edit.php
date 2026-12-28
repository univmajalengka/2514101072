<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['simpan'])) {
    http_response_code(403);
    set_flash('error', 'Akses ditolak', 'Perubahan data hanya dapat dilakukan melalui formulir ubah data.');
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (!$id) {
    set_flash('error', 'ID tidak valid', 'Data calon siswa yang dipilih tidak ditemukan.');
    header('Location: index.php?status=gagal');
    exit;
}

if (!verify_csrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
    http_response_code(403);
    set_flash('error', 'Sesi formulir kedaluwarsa', 'Muat ulang halaman ubah data lalu kirim kembali.');
    header('Location: edit-siswa.php?id=' . $id);
    exit;
}

$nama = trim((string) ($_POST['nama'] ?? ''));
$alamat = trim((string) ($_POST['alamat'] ?? ''));
$jk = trim((string) ($_POST['jenis_kelamin'] ?? ''));
$agama = trim((string) ($_POST['agama'] ?? ''));
$sekolah = trim((string) ($_POST['sekolah_asal'] ?? ''));

$errors = [];

if ($nama === '') {
    $errors['nama'] = 'Nama lengkap wajib diisi.';
} elseif (text_length($nama) > 64) {
    $errors['nama'] = 'Nama lengkap maksimal 64 karakter.';
}

if ($alamat === '') {
    $errors['alamat'] = 'Alamat lengkap wajib diisi.';
} elseif (text_length($alamat) > 255) {
    $errors['alamat'] = 'Alamat maksimal 255 karakter.';
}

if (!in_array($jk, allowed_jenis_kelamin(), true)) {
    $errors['jenis_kelamin'] = 'Pilih salah satu jenis kelamin yang tersedia.';
}

if (!in_array($agama, allowed_agama(), true)) {
    $errors['agama'] = 'Pilih salah satu agama yang tersedia.';
}

if ($sekolah === '') {
    $errors['sekolah_asal'] = 'Nama sekolah asal wajib diisi.';
} elseif (text_length($sekolah) > 64) {
    $errors['sekolah_asal'] = 'Nama sekolah asal maksimal 64 karakter.';
}

if (!empty($errors)) {
    $_SESSION['edit_errors'] = $errors;
    $_SESSION['edit_old'] = [
        'nama' => $nama,
        'alamat' => $alamat,
        'jenis_kelamin' => $jk,
        'agama' => $agama,
        'sekolah_asal' => $sekolah,
    ];
    header('Location: edit-siswa.php?id=' . $id);
    exit;
}

if ($db === null) {
    set_flash('error', 'Database tidak terhubung', 'Perubahan tidak dapat disimpan karena koneksi MySQL terputus.');
    header('Location: index.php?status=gagal');
    exit;
}

try {
    $sql = 'UPDATE calon_siswa SET nama = ?, alamat = ?, jenis_kelamin = ?, agama = ?, sekolah_asal = ? WHERE id = ?';
    $stmt = mysqli_prepare($db, $sql);
    mysqli_stmt_bind_param($stmt, 'sssssi', $nama, $alamat, $jk, $agama, $sekolah, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    set_flash('success', 'Data diperbarui', 'Perubahan data calon siswa atas nama ' . $nama . ' telah disimpan.');
    header('Location: index.php?status=diperbarui');
    exit;
} catch (mysqli_sql_exception $exception) {
    set_flash('error', 'Gagal memperbarui data', 'Terjadi kesalahan saat memperbarui data di database.');
    header('Location: index.php?status=gagal');
    exit;
}
