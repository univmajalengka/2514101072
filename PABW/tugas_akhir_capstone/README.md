# Tugas Akhir Capstone: Website Wisata Ocean Dream Samudra Ancol (PHP & MySQL CRUD)

**Identitas Mahasiswa**
- **Nama:** Adit Putra Arfiana
- **NPM:** 2514101072
- **Universitas:** Universitas Majalengka

## Tautan Website Live (HTTPS)

- **Website Online (HTTPS):** https://ocean-dream.42web.io/
- **Panel Kelola CRUD:** https://ocean-dream.42web.io/kelola.php
- **Cek Koneksi & Setup Database:** https://ocean-dream.42web.io/setup.php
- **Link Video Demo:** https://youtu.be/-8q8eUv1FOE?si=3Tchim1ji5wApN_X
- **Dokumen Capstone (PDF):** `DOKUMENTASI_CAPSTONE.pdf` (tersedia langsung di folder ini)

## Ringkasan Fitur

1. **Halaman Publik Editorial (`index.php`)**
   - Tampilan editorial wisata bahari responsif (desktop, tablet, dan seluler) lengkap dengan **Mode Terang & Mode Gelap** yang tersimpan otomatis di `localStorage`.
   - **Wahana & Jadwal Pertunjukan Dinamis** (`Dolphin Show`, `Sea Lion Show`, `Underwater Theater`, `Scorpion Pirates`, `Animal Educational Show`) diambil dari tabel MySQL `jadwal_pertunjukan` dengan pengalih jadwal Hari Kerja dan Akhir Pekan.
   - **Katalog Paket Wisata & Harga Dinamis** dari tabel MySQL `paket_wisata` lengkap dengan pengalih tarif **Hari Kerja (Weekday)** dan **Akhir Pekan (Weekend)**, filter kategori, pencarian langsung via `api/paket.php`, serta unduh daftar paket `.CSV` melalui `api/export_paket.php`.
   - **Galeri Dokumentasi & Video Kunjungan** berisi 6 foto dokumentasi asli dengan pratinjau lightbox (`<dialog>`) yang mendukung navigasi keyboard serta tautan video dokumentasi YouTube.
   - **Kalkulator Estimasi Biaya & Formulir Reservasi** yang otomatis mendeteksi tarif hari kerja atau akhir pekan sesuai tanggal kunjungan, memvalidasi minimal pengunjung, menyimpan pesanan ke tabel MySQL `reservasi` beserta kode booking (`ODS-YYYYMMDD-XXXX`), dan menyediakan tombol cetak ringkasan.
   - **Cek Status Kode Booking (AJAX)** langsung dari database melalui `api/reservasi.php`.

2. **Panel Kelola CRUD (`kelola.php`)**
   - Menggunakan **PDO Prepared Statements** dan perlindungan **CSRF token** pada setiap aksi tambah, ubah, dan hapus.
   - **CRUD Paket Wisata & Harga:** Tambah, cari/filter/urutkan, edit tarif weekday/weekend dan fasilitas, toggle status aktif/nonaktif 1 klik, pilih foto dokumentasi atau unggah gambar baru (JPG/PNG/WebP maks. 3 MB), dan hapus data lewat dialog konfirmasi.
   - **CRUD Jadwal Wahana:** Tambah, ubah, toggle status aktif/nonaktif, dan hapus jadwal pertunjukan.
   - **Kelola Reservasi Masuk (CRUD Penuh):** Catat reservasi baru, pantau daftar reservasi pengunjung, filter berdasarkan status atau kode booking, edit seluruh data pesanan, perbarui status (`menunggu`, `dikonfirmasi`, `selesai`, `dibatalkan`), dan hapus data lewat dialog konfirmasi.

> **Catatan data contoh:** Harga paket dan jam pertunjukan bawaan pada skema SQL adalah data contoh simulasi agar seluruh fitur CRUD dan kalkulator dapat langsung diuji. Tarif serta jadwal resmi mengikuti kebijakan pengelola Ancol.

## Struktur Folder Proyek

```text
tugas_akhir_capstone/
├── .htaccess
├── .gitignore
├── DOKUMENTASI_CAPSTONE.pdf
├── Jalankan-PHP-Lokal.bat
├── Salin-Ke-XAMPP.bat
├── README.md
├── index.php
├── kelola.php
├── setup.php
├── api/
│   ├── export_paket.php
│   ├── paket.php
│   └── reservasi.php
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── app.js
├── config/
│   ├── database.php
│   ├── database.prod.example.php
│   └── helpers.php
├── database/
│   ├── ocean_dream_db.sql
│   └── ocean_dream_infinityfree.sql
├── images/
│   ├── gambar-01.jpg ... gambar-06.jpg
└── uploads/
    └── .htaccess
```

## Cara Menjalankan Secara Lokal (XAMPP)

1. Buka **XAMPP Control Panel** lalu nyalakan **Apache** dan **MySQL**.
2. Salin isi folder `tugas_akhir_capstone` ke `C:\xampp\htdocs\ocean-dream` (atau klik ganda `Salin-Ke-XAMPP.bat`). Alternatif cepat tanpa menyalin: klik ganda `Jalankan-PHP-Lokal.bat`.
3. Siapkan database MySQL melalui salah satu cara berikut:
   - **Otomatis (1 klik):** Buka `http://localhost/ocean-dream/setup.php` lalu klik **Buat Database & Impor Data Contoh**.
   - **Manual (phpMyAdmin):** Buka `http://localhost/phpmyadmin`, pilih menu **Import**, lalu pilih file `database/ocean_dream_db.sql`.
4. Buka halaman utama di `http://localhost/ocean-dream/` dan panel pengelolaan di `http://localhost/ocean-dream/kelola.php`.

## Cara Hosting di InfinityFree

1. Buat database MySQL baru di panel InfinityFree.
2. Salin `config/database.prod.example.php` menjadi `config/database.prod.php` di server (`/htdocs/config/database.prod.php`) lalu isi hostname, nama database, username, dan password MySQL hosting Anda.
3. Unggah seluruh isi folder ke `/htdocs/` melalui FTP atau File Manager.
4. Buka `https://domain-anda/setup.php` dan klik tombol inisialisasi (atau impor file `database/ocean_dream_infinityfree.sql` via phpMyAdmin InfinityFree).
