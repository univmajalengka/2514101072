# Laporan Analisis Error dan Perbaikan Aplikasi

**Materi:** Menulis Kode dengan Prinsip Sesuai Guidelines dan Best Practices (Menangani Error di Aplikasi)  
**Studi Kasus:** Aplikasi Pendaftaran Siswa Baru SMK Coding (`form-daftar.php`, `proses-pendaftaran-2.php`, `koneksi.php`, `calon_siswa.sql`)

---

## Ringkasan Temuan

Dari pemeriksaan seluruh 4 file pada lembar tugas, teridentifikasi **10 masalah** yang terdiri dari 5 error kritis (menghentikan eksekusi atau membuka celah keamanan serius), 2 error tingkat tinggi (kegagalan runtime pada kondisi tertentu/server Linux), dan 3 masalah tingkat sedang (standar HTML5, aksesibilitas, dan skema database).

| Kode | File & Lokasi | Tingkat | Kategori | Ringkasan Error |
| :--- | :--- | :--- | :--- | :--- |
| ERR-01 | `proses-pendaftaran-2.php` (Baris 13) | Kritis | PHP Syntax | Variabel `sekolah` tidak diawali tanda `$` |
| ERR-02 | `koneksi.php` (Baris 5) | Kritis | Database | Password `"12345"` ditolak MySQL lokal default |
| ERR-03 | `calon_siswa.sql` & `koneksi.php` | Kritis | Database | Tidak ada `CREATE DATABASE` dan `USE pendaftaran_siswa` |
| ERR-04 | `proses-pendaftaran-2.php` (Baris 22, 25) | Kritis | Arsitektur | Redirect ke `index.php` yang tidak ada (404) dan tanpa `exit;` |
| ERR-05 | `proses-pendaftaran-2.php` (Baris 16-17) | Kritis | Keamanan | Interpolasi SQL langsung (SQL Injection, gagal saat ada apostrof `'`, `VALUE` bukan `VALUES`, tanpa `try-catch`) |
| ERR-06 | `proses-pendaftaran-2.php` (Baris 9-13) | Tinggi | PHP Runtime | `Undefined array key "jenis_kelamin"` jika radio button tidak dipilih |
| ERR-07 | Nama file (`Form-daftar.php`, `Koneksi.php`) | Tinggi | PHP Runtime | Ketidakkonsistenan huruf kapital gagal di server Linux (case-sensitive) |
| ERR-08 | `form-daftar.php` (Baris 1) | Sedang | HTML5 | `<DOCTYPE >` tidak valid (Quirks Mode), tanpa `lang`, `charset`, `viewport` |
| ERR-09 | `form-daftar.php` (Baris 13-37) | Sedang | Aksesibilitas | `<label for>` tidak cocok dengan `id` input, tanpa `required` dan `maxlength` |
| ERR-10 | `calon_siswa.sql` | Sedang | Database | Tanpa `IF NOT EXISTS`, memakai `latin1_swedish_ci`, `AUTO_INCREMENT=13` |

---

## Uraian Lengkap Error Message, Penjelasan, dan Perbaikan

### 1. ERR-01: Variabel `$sekolah` tidak diawali tanda `$` (`proses-pendaftaran-2.php`, Baris 13)

- **Error Message:**
  `Parse error: syntax error, unexpected token "=" (atau unexpected '=') in proses-pendaftaran-2.php on line 13`
- **Penjelasan:**
  Dalam bahasa PHP, setiap variabel wajib diawali simbol `$`. Penulisan `sekolah = $_POST['sekolah_asal'];` tidak valid secara sintaks sehingga PHP langsung menghentikan parsing seluruh file.
- **Perbaikan:**
  Ubah menjadi `$sekolah = trim((string) ($_POST['sekolah_asal'] ?? ''));`.

### 2. ERR-02: Password koneksi database salah pada server lokal default (`koneksi.php`, Baris 5)

- **Error Message:**
  `Fatal error / Warning: mysqli_connect(): (HY000/1045): Access denied for user 'root'@'localhost' (using password: YES)`
- **Penjelasan:**
  Kode menetapkan `$password = "12345";`, sedangkan instalasi standar XAMPP maupun Laragon memakai password kosong (`""`) untuk user `root`. Koneksi database langsung ditolak oleh MySQL.
- **Perbaikan:**
  Gunakan password default `""` (dengan opsi environment variable `DB_PASSWORD`) dan tangani kegagalan koneksi dengan blok `try-catch (mysqli_sql_exception)`.

### 3. ERR-03: Database `pendaftaran_siswa` belum dibuat (`calon_siswa.sql` & `koneksi.php`)

- **Error Message:**
  - Saat impor SQL: `ERROR 1046 (3D000): No database selected`
  - Saat PHP terhubung: `Fatal error: mysqli_sql_exception: Unknown database 'pendaftaran_siswa' (HY000/1049)`
- **Penjelasan:**
  Skrip `calon_siswa.sql` langsung menjalankan `CREATE TABLE` tanpa membuat atau memilih database `pendaftaran_siswa`.
- **Perbaikan:**
  Awali `calon_siswa.sql` dengan `CREATE DATABASE IF NOT EXISTS pendaftaran_siswa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` diikuti `USE pendaftaran_siswa;`.

### 4. ERR-04: Halaman tujuan redirect `index.php` tidak ditemukan (`proses-pendaftaran-2.php`, Baris 22 & 25)

- **Error Message:**
  `HTTP 404 Not Found: The requested URL /.../index.php was not found on this server`
- **Penjelasan:**
  Skrip mengalihkan browser ke `index.php?status=sukses` dan `index.php?status=gagal`, tetapi file `index.php` tidak tersedia di proyek tugas. Selain itu, tidak ada `exit;` setelah `header()`, dan komentar di baris 24 salah tulis `indek.ph`.
- **Perbaikan:**
  Buat file `index.php` untuk menampilkan notifikasi status pendaftaran serta tabel daftar calon siswa, dan tambahkan `exit;` setelah setiap `header('Location: ...')`.

### 5. ERR-05: Query SQL rentan SQL Injection, gagal pada tanda kutip, dan tanpa `try-catch` (`proses-pendaftaran-2.php`, Baris 16-17)

- **Error Message:**
  `Fatal error: Uncaught mysqli_sql_exception: You have an error in your SQL syntax near '...' at line 1`
- **Penjelasan:**
  Menyisipkan `'$nama'`, `'$alamat'`, dan seterusnya langsung ke string SQL menyebabkan error sintaks bila input mengandung tanda kutip tunggal (`'`) seperti `Ma'ruf` dan membuka celah SQL Injection. Selain itu, `VALUE` bukan standar ANSI SQL (`VALUES`), dan sejak PHP 8.1 kegagalan `mysqli_query()` melempar exception fatal sehingga blok `else` tidak tercapai.
- **Perbaikan:**
  Gunakan Prepared Statement (`mysqli_prepare`, `mysqli_stmt_bind_param`, `mysqli_stmt_execute`) dengan `VALUES (?, ?, ?, ?, ?)` di dalam blok `try-catch`.

### 6. ERR-06: `Undefined array key` saat radio button tidak dipilih (`proses-pendaftaran-2.php`, Baris 9-13)

- **Error Message:**
  `Warning: Undefined array key "jenis_kelamin" in proses-pendaftaran-2.php on line 11` (PHP 8+) atau `Notice: Undefined index: jenis_kelamin` (PHP 7)
- **Penjelasan:**
  Jika pengguna menekan tombol Daftar tanpa memilih radio button `jenis_kelamin`, browser tidak mengirimkan kunci tersebut di `$_POST`.
- **Perbaikan:**
  Gunakan `$_POST['jenis_kelamin'] ?? ''` dan validasi semua field di sisi server sebelum menyimpan ke database.

### 7. ERR-07: Ketidakkonsistenan huruf besar-kecil nama file (`Koneksi.php` vs `koneksi.php`)

- **Error Message:**
  `Warning: include(koneksi.php): Failed to open stream: No such file or directory`  
  `Fatal error: Uncaught TypeError: mysqli_query(): Argument #1 ($mysql) must be of type mysqli, null given`
- **Penjelasan:**
  Instruksi menulis `Koneksi.php`, `Form-daftar.php`, dan `Proses-pendaftaran-2.php` dengan huruf kapital di depan, sedangkan kode HTML/PHP memanggil versi huruf kecil. Pada sistem operasi Linux (hosting produksi), nama file bersifat case-sensitive.
- **Perbaikan:**
  Gunakan penamaan huruf kecil konsisten (`form-daftar.php`, `proses-pendaftaran-2.php`, `koneksi.php`) serta panggil `require_once __DIR__ . '/koneksi.php';`.

### 8. ERR-08: Deklarasi `<DOCTYPE >` tidak valid (`form-daftar.php`, Baris 1)

- **Error Message:**
  `HTML Validation Error: Saw <DOCTYPE > instead of <!DOCTYPE html>` (memicu browser *Quirks Mode*)
- **Penjelasan:**
  Tag `<DOCTYPE >` kurang tanda seru `!` dan kata kunci `html`, serta dokumen tidak memiliki `lang="id"`, `<meta charset="UTF-8">`, dan `<meta name="viewport">`.
- **Perbaikan:**
  Gunakan struktur dokumen HTML5 yang valid lengkap dengan `<!DOCTYPE html>`, `<html lang="id">`, charset UTF-8, dan meta viewport responsif.

### 9. ERR-09: `<label for>` tanpa pasangan `id` serta ketiadaan `required` dan `maxlength` (`form-daftar.php`, Baris 13-37)

- **Error Message:**
  `SQLSTATE[22001]: Data too long for column 'nama' at row 1` (jika teks melebihi 64 karakter pada MySQL Strict Mode)
- **Penjelasan:**
  Label tidak terhubung dengan input karena elemen input belum diberi atribut `id`. Tidak adanya `required` dan `maxlength` memungkinkan pengiriman data kosong atau melebihi batas kolom SQL (`64` dan `255` karakter).
- **Perbaikan:**
  Tambahkan `id` yang cocok dengan setiap `label for`, tambahkan `required`, `maxlength="64"` / `maxlength="255"`, dan validasi klien serta server.

### 10. ERR-10: Skema tabel `calon_siswa.sql` belum aman untuk impor ulang dan masih memakai `latin1`

- **Error Message:**
  `ERROR 1050 (42S01): Table 'calon_siswa' already exists`
- **Penjelasan:**
  Impor ulang file SQL akan gagal tanpa `IF NOT EXISTS`. Collation `latin1_swedish_ci` kurang ideal dibanding `utf8mb4_unicode_ci`, dan `AUTO_INCREMENT=13` membuat nomor ID awal melompat ke 13.
- **Perbaikan:**
  Gunakan `CREATE TABLE IF NOT EXISTS`, `DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`, dan `AUTO_INCREMENT=1`.
