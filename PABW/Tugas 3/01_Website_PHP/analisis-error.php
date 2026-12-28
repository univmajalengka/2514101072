<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

$page_title = 'Analisis & Perbaikan Error Tugas | SMK Coding';
$active_nav = 'analisis';

$findings = [
    [
        'id' => 'ERR-01',
        'category' => 'php',
        'category_label' => 'PHP Syntax & Runtime',
        'severity' => 'Kritis',
        'severity_class' => 'severity-kritis',
        'file' => 'proses-pendaftaran-2.php (Baris 13)',
        'title' => 'Variabel $sekolah tidak diawali tanda dolar ($)',
        'error_message' => "Parse error: syntax error, unexpected token \"=\" (atau unexpected '=') in proses-pendaftaran-2.php on line 13",
        'cause' => 'Pada PHP, setiap nama variabel wajib diawali tanda $. Penulisan sekolah = $_POST[\'sekolah_asal\']; membuat parser menganggap sekolah sebagai konstanta tak dikenal yang diikuti operator penugasan, sehingga seluruh skrip gagal dieksekusi sebelum dijalankan.',
        'fix_summary' => 'Tambahkan tanda $ di depan variabel menjadi $sekolah, lalu gunakan operator null coalescing (??) dan trim() agar aman terhadap input kosong.',
        'bad_code' => "\$agama = \$_POST['agama'];\nsekolah = \$_POST['sekolah_asal'];",
        'good_code' => "\$agama = trim((string) (\$_POST['agama'] ?? ''));\n\$sekolah = trim((string) (\$_POST['sekolah_asal'] ?? ''));",
    ],
    [
        'id' => 'ERR-02',
        'category' => 'database',
        'category_label' => 'Database & SQL',
        'severity' => 'Kritis',
        'severity_class' => 'severity-kritis',
        'file' => 'koneksi.php (Baris 5)',
        'title' => 'Password koneksi MySQL ("12345") ditolak server lokal default',
        'error_message' => "Fatal error / Warning: mysqli_connect(): (HY000/1045): Access denied for user 'root'@'localhost' (using password: YES)",
        'cause' => 'Pada instalasi default XAMPP dan Laragon, akun root MySQL memiliki password kosong (""). Mengisi $password = "12345" menyebabkan autentikasi gagal dan aplikasi berhenti pada blok die().',
        'fix_summary' => 'Ubah default $password menjadi string kosong ("") dengan dukungan environment variable, lalu bungkus mysqli_connect() dalam blok try-catch agar error tertangani rapi.',
        'bad_code' => "\$server = \"localhost\";\n\$user = \"root\";\n\$password = \"12345\";\n\$nama_database = \"pendaftaran_siswa\";\n\$db = mysqli_connect(\$server, \$user, \$password, \$nama_database);",
        'good_code' => "\$password = getenv('DB_PASSWORD') !== false ? (string) getenv('DB_PASSWORD') : '';\nmysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);\ntry {\n    \$db = mysqli_connect(\$server, \$user, \$password, \$nama_database);\n    mysqli_set_charset(\$db, 'utf8mb4');\n} catch (mysqli_sql_exception \$e) {\n    \$db_error = \$e->getMessage();\n}",
    ],
    [
        'id' => 'ERR-03',
        'category' => 'database',
        'category_label' => 'Database & SQL',
        'severity' => 'Kritis',
        'severity_class' => 'severity-kritis',
        'file' => 'calon_siswa.sql & koneksi.php',
        'title' => 'Database pendaftaran_siswa belum dibuat dalam skrip SQL',
        'error_message' => "ERROR 1046 (3D000): No database selected\nFatal error: mysqli_sql_exception: Unknown database 'pendaftaran_siswa' (HY000/1049)",
        'cause' => 'File calon_siswa.sql hanya berisi perintah CREATE TABLE tanpa CREATE DATABASE dan USE. Jika diimpor langsung ke MySQL, muncul error 1046. Jika PHP dijalankan sebelum database dibuat manual, mysqli_connect() gagal dengan error 1049.',
        'fix_summary' => 'Tambahkan perintah CREATE DATABASE IF NOT EXISTS pendaftaran_siswa dan USE pendaftaran_siswa di awal file calon_siswa.sql.',
        'bad_code' => "CREATE TABLE `calon_siswa` (\n  `id` INT(11) NOT NULL AUTO_INCREMENT,\n  ...\n);",
        'good_code' => "CREATE DATABASE IF NOT EXISTS `pendaftaran_siswa`\n  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\nUSE `pendaftaran_siswa`;\n\nCREATE TABLE IF NOT EXISTS `calon_siswa` (\n  ...\n);",
    ],
    [
        'id' => 'ERR-04',
        'category' => 'security',
        'category_label' => 'Keamanan & Arsitektur',
        'severity' => 'Kritis',
        'severity_class' => 'severity-kritis',
        'file' => 'proses-pendaftaran-2.php (Baris 22 & 25)',
        'title' => 'Target redirect index.php tidak tersedia (404 Not Found) dan tanpa exit',
        'error_message' => "HTTP 404 Not Found: The requested URL /.../index.php was not found on this server",
        'cause' => 'Setelah menyimpan data, proses-pendaftaran-2.php mengalihkan browser ke index.php?status=sukses atau index.php?status=gagal, tetapi file index.php tidak disertakan dalam paket tugas. Selain itu, header() tidak diikuti perintah exit; sehingga eksekusi skrip tidak segera berhenti (juga terdapat typo komentar indek.ph).',
        'fix_summary' => 'Buat halaman index.php yang membaca parameter ?status=sukses atau ?status=gagal serta menampilkan isi tabel calon_siswa, dan selalu tambahkan exit; tepat setelah header(\'Location: ...\').',
        'bad_code' => "if( \$query ) {\n    header('Location: index.php?status=sukses');\n} else {\n    // kalau gagal alihkan ke halaman indek.ph\n    header('Location: index.php?status=gagal');\n}",
        'good_code' => "if (\$executed) {\n    header('Location: index.php?status=sukses');\n    exit;\n}\nheader('Location: index.php?status=gagal');\nexit;",
    ],
    [
        'id' => 'ERR-05',
        'category' => 'security',
        'category_label' => 'Keamanan & Arsitektur',
        'severity' => 'Kritis',
        'severity_class' => 'severity-kritis',
        'file' => 'proses-pendaftaran-2.php (Baris 16-17)',
        'title' => 'Query SQL disusun dengan interpolasi string langsung (SQL Injection & error tanda kutip)',
        'error_message' => "Fatal error: Uncaught mysqli_sql_exception: You have an error in your SQL syntax near 'ruf', ...' at line 1",
        'cause' => 'Menyisipkan variabel input pengguna langsung ke string SQL membuat query rusak saat input berisi apostrof (misalnya nama Ma\'ruf) dan membuka celah SQL Injection. Selain itu, query memakai kata kunci VALUE (bukan standar ANSI VALUES) dan tidak dibungkus try-catch sehingga pada PHP 8.1+ langsung melempar Fatal Error tanpa masuk ke blok else.',
        'fix_summary' => 'Gunakan Prepared Statement (mysqli_prepare, mysqli_stmt_bind_param, mysqli_stmt_execute) dengan kata kunci VALUES dan penanganan try-catch.',
        'bad_code' => "\$sql = \"INSERT INTO calon_siswa (nama, alamat, jenis_kelamin, agama, sekolah_asal) VALUE ('\$nama', '\$alamat', '\$jk', '\$agama', '\$sekolah')\";\n\$query = mysqli_query(\$db, \$sql);",
        'good_code' => "\$sql = 'INSERT INTO calon_siswa (nama, alamat, jenis_kelamin, agama, sekolah_asal) VALUES (?, ?, ?, ?, ?)';\n\$stmt = mysqli_prepare(\$db, \$sql);\nmysqli_stmt_bind_param(\$stmt, 'sssss', \$nama, \$alamat, \$jk, \$agama, \$sekolah);\n\$executed = mysqli_stmt_execute(\$stmt);",
    ],
    [
        'id' => 'ERR-06',
        'category' => 'php',
        'category_label' => 'PHP Syntax & Runtime',
        'severity' => 'Tinggi',
        'severity_class' => 'severity-tinggi',
        'file' => 'proses-pendaftaran-2.php (Baris 9-13)',
        'title' => 'Undefined array key ketika radio button jenis_kelamin tidak dipilih',
        'error_message' => "Warning: Undefined array key \"jenis_kelamin\" in proses-pendaftaran-2.php on line 11 (PHP 8+)\nNotice: Undefined index: jenis_kelamin (PHP 7)",
        'cause' => 'Browser tidak mengirimkan field radio button dalam payload POST bila tidak satu pun opsi dipilih. Mengakses $_POST[\'jenis_kelamin\'] secara langsung tanpa pengecekan menghasilkan Warning PHP dan menyimpan string kosong ke kolom NOT NULL.',
        'fix_summary' => 'Ambil seluruh data POST dengan operator ?? \'\', lakukan validasi wajib diisi dan daftar nilai yang diizinkan (whitelist) di sisi server sebelum menjalankan INSERT.',
        'bad_code' => "\$jk = \$_POST['jenis_kelamin'];",
        'good_code' => "\$jk = trim((string) (\$_POST['jenis_kelamin'] ?? ''));\nif (!in_array(\$jk, allowed_jenis_kelamin(), true)) {\n    \$errors['jenis_kelamin'] = 'Pilih salah satu jenis kelamin yang tersedia.';\n}",
    ],
    [
        'id' => 'ERR-07',
        'category' => 'php',
        'category_label' => 'PHP Syntax & Runtime',
        'severity' => 'Tinggi',
        'severity_class' => 'severity-tinggi',
        'file' => 'Koneksi.php, Form-daftar.php, Proses-pendaftaran-2.php',
        'title' => 'Penamaan huruf besar-kecil file tidak konsisten (case-sensitive error di Linux)',
        'error_message' => "Warning: include(koneksi.php): Failed to open stream: No such file or directory\nFatal error: Uncaught TypeError: mysqli_query(): Argument #1 (\$mysql) must be of type mysqli, null given",
        'cause' => 'Pada daftar soal, nama file ditulis berawalan huruf kapital (Form-daftar.php, Koneksi.php, Proses-pendaftaran-2.php), sedangkan kode memanggil huruf kecil (action="proses-pendaftaran-2.php" dan include("koneksi.php")). Di server Linux yang case-sensitive, file tidak ditemukan.',
        'fix_summary' => 'Seragamkan seluruh nama file memakai huruf kecil dengan tanda hubung (kebab-case): form-daftar.php, proses-pendaftaran-2.php, koneksi.php, dan gunakan require_once __DIR__ . \'/koneksi.php\'.',
        'bad_code' => "include(\"koneksi.php\"); // gagal jika nama file di disk Koneksi.php",
        'good_code' => "require_once __DIR__ . '/koneksi.php'; // konsisten huruf kecil di semua file",
    ],
    [
        'id' => 'ERR-08',
        'category' => 'html',
        'category_label' => 'HTML & Aksesibilitas',
        'severity' => 'Sedang',
        'severity_class' => 'severity-sedang',
        'file' => 'form-daftar.php (Baris 1-5)',
        'title' => 'Deklarasi <DOCTYPE > tidak valid serta tidak ada lang, charset, dan viewport',
        'error_message' => "HTML Validation Error: Saw <DOCTYPE > instead of <!DOCTYPE html> (Browser masuk ke Quirks Mode)",
        'cause' => 'Penulisan <DOCTYPE > tanpa tanda seru (!) dan kata kunci html dianggap tag tak dikenal oleh browser sehingga memicu Quirks Mode. Ketiadaan meta charset, viewport, dan lang="id" merusak tampilan seluler dan pelafalan pembaca layar.',
        'fix_summary' => 'Gunakan deklarasi standar HTML5 lengkap: <!DOCTYPE html>, <html lang="id">, <meta charset="UTF-8">, dan <meta name="viewport" content="width=device-width, initial-scale=1.0">.',
        'bad_code' => "<DOCTYPE >\n<html>\n<head>\n  <title>Formulir Pendaftaran Siswa Baru | SMK Coding</title>\n</head>",
        'good_code' => "<!DOCTYPE html>\n<html lang=\"id\">\n<head>\n  <meta charset=\"UTF-8\">\n  <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n  <title>Formulir Pendaftaran Siswa Baru | SMK Coding</title>\n</head>",
    ],
    [
        'id' => 'ERR-09',
        'category' => 'html',
        'category_label' => 'HTML & Aksesibilitas',
        'severity' => 'Sedang',
        'severity_class' => 'severity-sedang',
        'file' => 'form-daftar.php (Baris 13-37)',
        'title' => 'Atribut label for tidak memiliki id pasangan, serta input tanpa required dan maxlength',
        'error_message' => "Database Error (Strict Mode): SQLSTATE[22001]: Data too long for column 'nama' at row 1\nA11y Defect: <label for=\"nama\"> tidak terhubung ke kontrol input",
        'cause' => 'Elemen input hanya memakai atribut name tanpa id, sehingga mengklik label tidak memfokuskan input dan pembaca layar gagal mengaitkannya. Selain itu, input tanpa maxlength memungkinkan pengguna memasukkan teks lebih dari 64 atau 255 karakter sehingga gagal di MySQL Strict Mode.',
        'fix_summary' => 'Tambahkan atribut id yang cocok dengan label for, sertakan required, maxlength sesuai kapasitas kolom SQL, serta penghitung karakter dan pesan error spesifik per kolom.',
        'bad_code' => "<label for=\"nama\">Nama: </label>\n<input type=\"text\" name=\"nama\" placeholder=\"nama lengkap\" />",
        'good_code' => "<label for=\"nama\">Nama Lengkap</label>\n<input type=\"text\" id=\"nama\" name=\"nama\" maxlength=\"64\" required>",
    ],
    [
        'id' => 'ERR-10',
        'category' => 'database',
        'category_label' => 'Database & SQL',
        'severity' => 'Sedang',
        'severity_class' => 'severity-sedang',
        'file' => 'calon_siswa.sql (Baris 1-12)',
        'title' => 'Skema SQL tanpa IF NOT EXISTS, masih memakai latin1, dan AUTO_INCREMENT=13',
        'error_message' => "ERROR 1050 (42S01): Table 'calon_siswa' already exists (saat diimpor ulang)",
        'cause' => 'Ketiadaan klausa IF NOT EXISTS membuat impor ulang gagal. Collation latin1_swedish_ci tidak mendukung penuh karakter Unicode modern, dan AUTO_INCREMENT=13 (sisa ekspor lama) menyebabkan pendaftar pertama mendapat ID 13, bukan 1.',
        'fix_summary' => 'Gunakan CREATE TABLE IF NOT EXISTS, perbarui charset/collation ke utf8mb4 / utf8mb4_unicode_ci, dan atur ulang AUTO_INCREMENT=1.',
        'bad_code' => "CREATE TABLE `calon_siswa` (\n  ...\n)\nCOLLATE='latin1_swedish_ci'\nENGINE=InnoDB\nAUTO_INCREMENT=13;",
        'good_code' => "CREATE TABLE IF NOT EXISTS `calon_siswa` (\n  ...\n) ENGINE=InnoDB\n  DEFAULT CHARSET=utf8mb4\n  COLLATE=utf8mb4_unicode_ci\n  AUTO_INCREMENT=1;",
    ],
];

require __DIR__ . '/includes/header.php';
?>

<section class="page-intro">
  <span class="section-index">03 / Dokumentasi tugas</span>
  <div class="page-intro-row">
    <div>
      <h1>Analisis Error &amp; Panduan Perbaikan</h1>
      <p class="page-lead">
        Jawaban lengkap Tugas 1 dan Tugas 2 materi Menulis Kode dengan Prinsip Guidelines dan Best Practices. Seluruh 10 temuan error dari kode sumber PDF telah diidentifikasi, dijelaskan pesan errornya, dan diterapkan perbaikannya pada aplikasi ini.
      </p>
    </div>
    <div class="btn-group">
      <button type="button" id="print-report" class="btn btn-primary">Cetak / Simpan PDF</button>
      <a href="form-daftar.php" class="btn btn-secondary">Uji Formulir Perbaikan</a>
    </div>
  </div>
</section>

<div class="tab-bar" role="tablist" aria-label="Filter kategori error" data-analysis-tabs>
  <button type="button" role="tab" id="tab-semua" class="tab-btn" data-category="semua" aria-selected="true" tabindex="0">Semua (10)</button>
  <button type="button" role="tab" id="tab-php" class="tab-btn" data-category="php" aria-selected="false" tabindex="-1">PHP Syntax &amp; Runtime (3)</button>
  <button type="button" role="tab" id="tab-database" class="tab-btn" data-category="database" aria-selected="false" tabindex="-1">Database &amp; SQL (3)</button>
  <button type="button" role="tab" id="tab-security" class="tab-btn" data-category="security" aria-selected="false" tabindex="-1">Keamanan &amp; Arsitektur (2)</button>
  <button type="button" role="tab" id="tab-html" class="tab-btn" data-category="html" aria-selected="false" tabindex="-1">HTML &amp; Aksesibilitas (2)</button>
</div>

<p id="finding-count" class="filter-status" aria-live="polite">
  Menampilkan <?= count($findings) ?> dari <?= count($findings) ?> temuan error.
</p>

<div class="analysis-list">
  <?php foreach ($findings as $index => $item): ?>
    <?php $code_id = 'fix-code-' . ($index + 1); ?>
    <article class="finding-item" data-finding-category="<?= e($item['category']) ?>">
      <div class="finding-header">
        <div>
          <span class="section-index"><?= e($item['id']) ?> &middot; <?= e($item['file']) ?></span>
          <h2><?= e($item['title']) ?></h2>
        </div>
        <div class="finding-meta">
          <span><?= e($item['category_label']) ?></span>
          <span class="severity-tag <?= e($item['severity_class']) ?>"><?= e($item['severity']) ?></span>
        </div>
      </div>

      <p class="finding-explanation"><strong>Pesan Error yang Teridentifikasi:</strong></p>
      <pre class="error-msg-box"><code><?= e($item['error_message']) ?></code></pre>

      <p class="finding-explanation">
        <strong>Penjelasan Penyebab:</strong> <?= e($item['cause']) ?>
      </p>
      <p class="finding-explanation">
        <strong>Cara Memperbaiki:</strong> <?= e($item['fix_summary']) ?>
      </p>

      <div class="code-compare">
        <div class="code-pane">
          <div class="code-pane-label">
            <span>Kode Bermasalah (Dari Tugas PDF)</span>
          </div>
          <pre class="code-block"><code><?= e($item['bad_code']) ?></code></pre>
        </div>

        <div class="code-pane">
          <div class="code-pane-label">
            <span>Kode Perbaikan (Best Practice)</span>
            <button
              type="button"
              class="copy-btn"
              data-copy-target="<?= e($code_id) ?>"
              data-original-label="Salin"
            >Salin</button>
          </div>
          <pre class="code-block"><code id="<?= e($code_id) ?>"><?= e($item['good_code']) ?></code></pre>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
