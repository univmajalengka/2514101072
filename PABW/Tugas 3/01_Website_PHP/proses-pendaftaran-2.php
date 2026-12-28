<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['daftar'])) {
    http_response_code(403);
    set_flash(
        'error',
        'Akses ditolak',
        'Halaman pemrosesan pendaftaran hanya menerima pengiriman resmi dari formulir pendaftaran.'
    );
    header('Location: form-daftar.php');
    exit;
}

if (!verify_csrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
    http_response_code(403);
    set_flash(
        'error',
        'Sesi formulir kedaluwarsa',
        'Token keamanan tidak valid. Muat ulang formulir lalu kirim kembali data Anda.'
    );
    header('Location: form-daftar.php');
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
    $_SESSION['form_errors'] = $errors;
    $_SESSION['form_old'] = [
        'nama' => $nama,
        'alamat' => $alamat,
        'jenis_kelamin' => $jk,
        'agama' => $agama,
        'sekolah_asal' => $sekolah,
    ];
    header('Location: form-daftar.php');
    exit;
}

if ($db === null) {
    set_flash(
        'error',
        'Database tidak terhubung',
        'Data belum tersimpan karena koneksi ke MySQL gagal. Periksa layanan MySQL dan file koneksi.php.'
    );
    header('Location: index.php?status=gagal');
    exit;
}

try {
    $sql = 'INSERT INTO calon_siswa (nama, alamat, jenis_kelamin, agama, sekolah_asal) VALUES (?, ?, ?, ?, ?)';
    $stmt = mysqli_prepare($db, $sql);
    mysqli_stmt_bind_param($stmt, 'sssss', $nama, $alamat, $jk, $agama, $sekolah);
    $executed = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if ($executed) {
        set_flash(
            'success',
            'Pendaftaran berhasil disimpan',
            'Data calon siswa atas nama ' . $nama . ' telah masuk ke database pendaftaran_siswa.'
        );
        header('Location: index.php?status=sukses');
        exit;
    }

    set_flash(
        'error',
        'Gagal menyimpan pendaftaran',
        'Perintah penyimpanan tidak berhasil dijalankan. Silakan coba kembali.'
    );
    header('Location: index.php?status=gagal');
    exit;
} catch (mysqli_sql_exception $exception) {
    set_flash(
        'error',
        'Terjadi kesalahan database',
        'Data gagal disimpan ke tabel calon_siswa. Pastikan struktur tabel sudah sesuai dengan calon_siswa.sql.'
    );
    header('Location: index.php?status=gagal');
    exit;
}
