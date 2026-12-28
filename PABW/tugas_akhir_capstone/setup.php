<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

$statusMessage = null;
$statusType = 'warn';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'init_db') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $statusType = 'error';
        $statusMessage = 'Token keamanan tidak valid. Muat ulang halaman lalu coba kembali.';
    } else {
        $directErr = null;
        $targetPdo = get_db($directErr);
        $sqlFile = $targetPdo
            ? __DIR__ . '/database/ocean_dream_infinityfree.sql'
            : __DIR__ . '/database/ocean_dream_db.sql';

        if (!is_file($sqlFile)) {
            $statusType = 'error';
            $statusMessage = 'File skema SQL tidak ditemukan.';
        } else {
            if (!$targetPdo) {
                $serverErr = null;
                $targetPdo = get_server_pdo($serverErr);
                if (!$targetPdo) {
                    $statusType = 'error';
                    $statusMessage = $serverErr ?: 'Layanan MySQL belum aktif atau konfigurasi database belum sesuai.';
                }
            }

            if ($targetPdo) {
                try {
                    $sql = file_get_contents($sqlFile);
                    if ($sql === false) {
                        throw new RuntimeException('File SQL tidak dapat dibaca.');
                    }
                    // Strip full-line SQL comments before splitting statements safely.
                    $lines = preg_split('/\r\n|\r|\n/', $sql) ?: [];
                    $filtered = array_filter($lines, static fn(string $line): bool => !str_starts_with(ltrim($line), '--'));
                    $cleanSql = implode("\n", $filtered);
                    $statements = array_filter(
                        array_map('trim', explode(';', $cleanSql)),
                        static fn(string $stmt): bool => $stmt !== ''
                    );
                    foreach ($statements as $statement) {
                        $targetPdo->exec($statement);
                    }
                    $statusType = 'success';
                    $statusMessage = 'Tabel dan data contoh simulasi pada database "' . DB_NAME . '" berhasil disiapkan.';
                } catch (Throwable $e) {
                    $statusType = 'error';
                    $statusMessage = 'Gagal menjalankan skrip SQL: ' . $e->getMessage();
                }
            }
        }
    }
}

$dbErr = null;
$pdo = get_db($dbErr);
$counts = null;

if ($pdo) {
    try {
        $counts = [
            'paket' => (int) $pdo->query('SELECT COUNT(*) FROM paket_wisata')->fetchColumn(),
            'jadwal' => (int) $pdo->query('SELECT COUNT(*) FROM jadwal_pertunjukan')->fetchColumn(),
            'reservasi' => (int) $pdo->query('SELECT COUNT(*) FROM reservasi')->fetchColumn(),
        ];
    } catch (PDOException $e) {
        $dbErr = 'Database ditemukan tetapi tabel belum dibuat: ' . $e->getMessage();
    }
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inisialisasi Database MySQL | Ocean Dream Samudra</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>
    (() => {
      try {
        const s = localStorage.getItem('ods_theme');
        const d = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.dataset.theme = (s === 'dark' || s === 'light') ? s : (d ? 'dark' : 'light');
      } catch (e) {}
    })();
  </script>
  <script src="assets/js/app.js" defer></script>
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php" class="brand-mark">
        <span class="brand-title">Ocean Dream Samudra</span>
        <span class="brand-sub">Penyiapan Database MySQL XAMPP</span>
      </a>
      <div class="header-actions">
        <button type="button" class="theme-toggle" data-theme-toggle aria-pressed="false" aria-label="Aktifkan mode gelap">
          <svg class="icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
          </svg>
          <svg class="icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="4"></circle>
            <line x1="12" y1="2" x2="12" y2="5"></line>
            <line x1="12" y1="19" x2="12" y2="22"></line>
            <line x1="4.22" y1="4.22" x2="6.34" y2="6.34"></line>
            <line x1="17.66" y1="17.66" x2="19.78" y2="19.78"></line>
            <line x1="2" y1="12" x2="5" y2="12"></line>
            <line x1="19" y1="12" x2="22" y2="12"></line>
            <line x1="4.22" y1="19.78" x2="6.34" y2="17.66"></line>
            <line x1="17.66" y1="6.34" x2="19.78" y2="4.22"></line>
          </svg>
          <span class="theme-label">Gelap</span>
        </button>
        <a href="index.php" class="btn btn-outline btn-sm">Website Publik</a>
        <a href="kelola.php" class="btn btn-secondary btn-sm">Panel CRUD</a>
      </div>
    </div>
  </header>

  <main id="main-content" class="container section-pad" style="max-width: 780px;">
    <span class="section-label">Utilitas XAMPP</span>
    <h1>Status &amp; Inisialisasi Database MySQL</h1>
    <p class="section-lead" style="margin-bottom: 1.5rem;">
      Halaman ini membantu menyiapkan database <code><?= e(DB_NAME) ?></code> dan tabel utama secara langsung tanpa perlu impor manual ke phpMyAdmin.
    </p>

    <?php if ($statusMessage !== null): ?>
      <div class="alert <?= $statusType === 'success' ? 'alert-success' : 'alert-error' ?>" role="alert">
        <p><?= e($statusMessage) ?></p>
      </div>
    <?php endif; ?>

    <div class="panel" style="margin-bottom: 1.25rem;">
      <h2 style="font-size: 1.35rem; margin-bottom: 0.75rem;">Kondisi koneksi saat ini</h2>
      <ul class="info-list">
        <li>
          <strong>Host &amp; Port MySQL</strong>
          <span class="tabular"><?= e(DB_HOST) ?>:<?= e(DB_PORT) ?> (pengguna: <?= e(DB_USER) ?>)</span>
        </li>
        <li>
          <strong>Nama Database</strong>
          <?= e(DB_NAME) ?>
        </li>
        <li>
          <strong>Status Koneksi</strong>
          <?php if ($counts !== null): ?>
            <span class="badge badge-active">Terhubung &amp; Siap Digunakan</span>
          <?php else: ?>
            <span class="badge badge-danger">Belum Siap</span>
            <p style="margin: 0.45rem 0 0; color: var(--status-danger-text);"><?= e($dbErr) ?></p>
          <?php endif; ?>
        </li>
        <?php if ($counts !== null): ?>
          <li>
            <strong>Jumlah Data Terdaftar</strong>
            <span class="tabular">
              Paket Wisata: <?= $counts['paket'] ?> · Jadwal Pertunjukan: <?= $counts['jadwal'] ?> · Reservasi: <?= $counts['reservasi'] ?>
            </span>
          </li>
        <?php endif; ?>
      </ul>

      <form method="post" action="setup.php" style="margin-top: 1.35rem; display: flex; flex-wrap: wrap; gap: 0.75rem;">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="init_db">
        <button type="submit" class="btn btn-primary">
          <?= $counts !== null ? 'Pastikan Tabel & Data Awal Tersedia' : 'Buat Database & Impor Data Contoh' ?>
        </button>
        <a href="kelola.php" class="btn btn-outline">Buka Panel Kelola CRUD</a>
      </form>
    </div>

    <div class="panel panel-sand">
      <h2 style="font-size: 1.2rem; margin-bottom: 0.5rem;">Alternatif impor manual via phpMyAdmin</h2>
      <p style="margin: 0; color: var(--muted); font-size: 0.9375rem;">
        Buka <strong>http://localhost/phpmyadmin</strong>, klik menu <strong>Import</strong>, lalu pilih file <code>database/ocean_dream_db.sql</code> yang ada di dalam folder proyek ini.
      </p>
    </div>
  </main>
</body>
</html>
