# Portal PPDB SMK Coding (PHP & MySQL)

Aplikasi pendaftaran siswa baru **SMK Coding** berbasis PHP dan MySQL yang memperbaiki seluruh error dari modul tugas *Menulis Kode dengan Prinsip Sesuai Guidelines dan Best Practices*, dilengkapi antarmuka modern bergaya editorial akademik (mode Terang dan Gelap).

## Daftar File

- `index.php`: Halaman utama penerimaan status (`?status=sukses` / `?status=gagal`), daftar calon siswa, pencarian dan filter, serta konfirmasi hapus.
- `form-daftar.php`: Formulir pendaftaran siswa baru dengan HTML5 valid, validasi klien & server, penghitung karakter, dan perlindungan CSRF.
- `proses-pendaftaran-2.php`: Pemroses simpan pendaftaran aman dengan Prepared Statement, validasi server, dan penanganan error `try-catch`.
- `edit-siswa.php` & `proses-edit.php`: Halaman dan pemroses pembaruan data calon siswa.
- `hapus-siswa.php`: Pemroses hapus data calon siswa melalui POST dengan validasi CSRF.
- `koneksi.php`: Koneksi MySQLi dengan `utf8mb4`, `try-catch`, helper anti-XSS `e()`, dan helper token CSRF.
- `calon_siswa.sql`: Skrip pembuatan database `pendaftaran_siswa` dan tabel `calon_siswa`.
- `analisis-error.php`: Halaman web berisi uraian 10 temuan error dari tugas PDF lengkap dengan filter kategori dan fitur cetak PDF.
- `LAPORAN_ERROR.md`: Versi dokumen Markdown dari laporan analisis error.
- `DESIGN.md`: Dokumentasi arah desain, token warna terverifikasi WCAG AA, dan alasan keputusan visual.

## Cara Menjalankan di Lokal (XAMPP / Laragon)

1. Salin folder `portal-ppdb-smk-coding` ke direktori server web lokal:
   - XAMPP: `C:\xampp\htdocs\portal-ppdb-smk-coding`
   - Laragon: `C:\laragon\www\portal-ppdb-smk-coding`
2. Nyalakan layanan **Apache** dan **MySQL** dari panel kontrol XAMPP atau Laragon.
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), pilih menu **Import**, lalu unggah file `calon_siswa.sql`. Database `pendaftaran_siswa` dan tabel `calon_siswa` akan dibuat otomatis.
4. Jika MySQL lokal Anda menggunakan password selain kosong, sesuaikan `$password` di `koneksi.php` (atau atur environment variable `DB_PASSWORD`).
5. Buka browser dan akses:
   - Daftar pendaftar: `http://localhost/portal-ppdb-smk-coding/index.php`
   - Formulir pendaftaran: `http://localhost/portal-ppdb-smk-coding/form-daftar.php`
   - Laporan analisis error: `http://localhost/portal-ppdb-smk-coding/analisis-error.php`
