<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

$dbError = null;
$pdo = get_db($dbError);

$bookingErrors = [];
$bookingOld = [
    'paket_id' => '',
    'nama_pengunjung' => '',
    'email' => '',
    'telepon' => '',
    'tanggal_kunjungan' => date('Y-m-d', strtotime('+1 day')),
    'jumlah_pengunjung' => '2',
    'catatan' => '',
];
$bookingReceipt = $_SESSION['ods_last_receipt'] ?? null;
unset($_SESSION['ods_last_receipt']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'buat_reservasi') {
    $bookingOld = [
        'paket_id' => trim((string) ($_POST['paket_id'] ?? '')),
        'nama_pengunjung' => trim((string) ($_POST['nama_pengunjung'] ?? '')),
        'email' => trim((string) ($_POST['email'] ?? '')),
        'telepon' => trim((string) ($_POST['telepon'] ?? '')),
        'tanggal_kunjungan' => trim((string) ($_POST['tanggal_kunjungan'] ?? '')),
        'jumlah_pengunjung' => trim((string) ($_POST['jumlah_pengunjung'] ?? '1')),
        'catatan' => trim((string) ($_POST['catatan'] ?? '')),
    ];

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $bookingErrors['form'] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu kirim ulang reservasi.';
    } elseif (!$pdo) {
        $bookingErrors['form'] = $dbError ?: 'Database tidak tersedia saat menyimpan reservasi.';
    } else {
        $paketId = filter_var($bookingOld['paket_id'], FILTER_VALIDATE_INT);
        $jumlah = filter_var($bookingOld['jumlah_pengunjung'], FILTER_VALIDATE_INT);

        if (!$paketId || $paketId < 1) {
            $bookingErrors['paket_id'] = 'Pilih salah satu paket wisata yang tersedia.';
        }
        if (mb_strlen($bookingOld['nama_pengunjung']) < 3) {
            $bookingErrors['nama_pengunjung'] = 'Masukkan nama pengunjung minimal 3 karakter.';
        }
        if (!filter_var($bookingOld['email'], FILTER_VALIDATE_EMAIL)) {
            $bookingErrors['email'] = 'Masukkan alamat email yang valid (contoh: nama@contoh.com).';
        }
        if (!preg_match('/^[0-9+\s-]{8,20}$/', $bookingOld['telepon'])) {
            $bookingErrors['telepon'] = 'Masukkan nomor telepon aktif (8 sampai 20 digit angka).';
        }

        $visitDateObj = DateTimeImmutable::createFromFormat('Y-m-d', $bookingOld['tanggal_kunjungan']);
        $today = new DateTimeImmutable('today');
        if (!$visitDateObj || $visitDateObj->format('Y-m-d') !== $bookingOld['tanggal_kunjungan']) {
            $bookingErrors['tanggal_kunjungan'] = 'Pilih tanggal kunjungan yang valid.';
        } elseif ($visitDateObj < $today) {
            $bookingErrors['tanggal_kunjungan'] = 'Tanggal kunjungan tidak boleh sebelum hari ini.';
        }

        if (!$jumlah || $jumlah < 1 || $jumlah > 200) {
            $bookingErrors['jumlah_pengunjung'] = 'Jumlah pengunjung harus antara 1 sampai 200 orang.';
        }

        $selectedPaket = null;
        if (empty($bookingErrors)) {
            $stmt = $pdo->prepare('SELECT * FROM paket_wisata WHERE id = ? AND status = "aktif" LIMIT 1');
            $stmt->execute([$paketId]);
            $selectedPaket = $stmt->fetch();
            if (!$selectedPaket) {
                $bookingErrors['paket_id'] = 'Paket wisata tidak ditemukan atau sedang nonaktif.';
            } elseif ($jumlah < (int) $selectedPaket['min_pengunjung']) {
                $bookingErrors['jumlah_pengunjung'] = 'Paket ' . $selectedPaket['nama_paket'] . ' memerlukan minimal ' . (int) $selectedPaket['min_pengunjung'] . ' pengunjung.';
            }
        }

        if (empty($bookingErrors) && $selectedPaket) {
            $dayType = detect_day_type($bookingOld['tanggal_kunjungan']);
            $unitPrice = $dayType === 'weekend'
                ? (int) $selectedPaket['harga_weekend']
                : (int) $selectedPaket['harga_weekday'];
            $totalPrice = $unitPrice * (int) $jumlah;
            $kodeBooking = generate_booking_code();

            $insert = $pdo->prepare(
                'INSERT INTO reservasi
                (kode_booking, paket_id, nama_paket_snapshot, nama_pengunjung, email, telepon, tanggal_kunjungan, tipe_hari, jumlah_pengunjung, harga_satuan, total_harga, catatan, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "menunggu")'
            );
            $insert->execute([
                $kodeBooking,
                (int) $selectedPaket['id'],
                $selectedPaket['nama_paket'],
                $bookingOld['nama_pengunjung'],
                $bookingOld['email'],
                $bookingOld['telepon'],
                $bookingOld['tanggal_kunjungan'],
                $dayType,
                (int) $jumlah,
                $unitPrice,
                $totalPrice,
                mb_substr($bookingOld['catatan'], 0, 255),
            ]);

            $_SESSION['ods_last_receipt'] = [
                'kode_booking' => $kodeBooking,
                'nama_paket' => $selectedPaket['nama_paket'],
                'nama_pengunjung' => $bookingOld['nama_pengunjung'],
                'email' => $bookingOld['email'],
                'telepon' => $bookingOld['telepon'],
                'tanggal_kunjungan' => $bookingOld['tanggal_kunjungan'],
                'tipe_hari' => $dayType,
                'jumlah_pengunjung' => (int) $jumlah,
                'harga_satuan' => $unitPrice,
                'total_harga' => $totalPrice,
                'catatan' => $bookingOld['catatan'],
            ];

            header('Location: index.php#reservasi');
            exit;
        }
    }
}

$packages = [];
$categories = [];
$showtimes = [];

if ($pdo) {
    try {
        $packages = $pdo->query(
            'SELECT * FROM paket_wisata WHERE status = "aktif" ORDER BY urutan ASC, id ASC'
        )->fetchAll();

        $categories = $pdo->query(
            'SELECT DISTINCT kategori FROM paket_wisata WHERE status = "aktif" ORDER BY kategori ASC'
        )->fetchAll(PDO::FETCH_COLUMN);

        $showtimes = $pdo->query(
            'SELECT * FROM jadwal_pertunjukan WHERE status = "aktif" ORDER BY urutan ASC, id ASC'
        )->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Tabel database belum lengkap di "' . DB_NAME . '". Jalankan Inisialisasi Database untuk membuat tabel dan data contoh.';
    }
}

$galleryPhotos = [
    ['src' => 'images/gambar-01.jpg', 'title' => 'Gerbang Samudra', 'alt' => 'Gerbang masuk utama Ocean Dream Samudra Ancol', 'w' => 900, 'h' => 1200],
    ['src' => 'images/gambar-03.jpg', 'title' => 'Kolam Penguin', 'alt' => 'Penguin berenang di kolam kaca Ocean Dream Samudra', 'w' => 636, 'h' => 1200],
    ['src' => 'images/gambar-04.jpg', 'title' => 'Area Akuarium Besar', 'alt' => 'Pengunjung mengamati ikan laut di depan akuarium besar', 'w' => 675, 'h' => 1200],
    ['src' => 'images/gambar-02.jpg', 'title' => 'Pertunjukan Lumba-lumba', 'alt' => 'Lumba-lumba melompat di kolam pertunjukan Ocean Dream Samudra', 'w' => 675, 'h' => 1200],
    ['src' => 'images/gambar-05.jpg', 'title' => 'Suvenir Satwa Laut', 'alt' => 'Pilihan boneka hiu dan satwa laut di toko suvenir', 'w' => 675, 'h' => 1200],
    ['src' => 'images/gambar-06.jpg', 'title' => 'Atraksi Arena Utama', 'alt' => 'Atraksi lumba-lumba bersama pelatih di pentas utama', 'w' => 900, 'h' => 1200],
];

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ocean Dream Samudra Ancol | Wisata Bahari &amp; Harga Paket</title>
  <meta name="description" content="Informasi wahana edukasi satwa laut, jadwal pertunjukan, harga paket wisata, dan simulasi reservasi Ocean Dream Samudra Ancol.">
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
  <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php" class="brand-mark">
        <span class="brand-title">Ocean Dream Samudra</span>
        <span class="brand-sub">Taman Impian Jaya Ancol</span>
      </a>

      <nav class="desktop-nav" aria-label="Navigasi utama">
        <a href="#wahana">Wahana &amp; Jadwal</a>
        <a href="#paket">Paket &amp; Harga</a>
        <a href="#galeri">Galeri &amp; Video</a>
        <a href="#reservasi">Reservasi</a>
      </nav>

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
        <a href="kelola.php" class="btn btn-outline btn-sm nav-manage-link">Kelola CRUD</a>
        <button
          type="button"
          id="mobile-menu-toggle"
          class="menu-toggle"
          aria-expanded="false"
          aria-controls="mobile-drawer"
        >
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
          </svg>
          <span>Menu</span>
        </button>
      </div>
    </div>
  </header>

  <div id="mobile-drawer-backdrop" class="mobile-drawer-backdrop" hidden></div>
  <aside id="mobile-drawer" class="mobile-drawer" aria-label="Menu navigasi seluler" hidden>
    <div class="drawer-header">
      <span class="brand-title">Navigasi</span>
      <button type="button" id="mobile-drawer-close" class="btn btn-outline btn-sm">Tutup</button>
    </div>
    <nav class="drawer-nav" aria-label="Tautan halaman">
      <a href="#beranda">Beranda</a>
      <a href="#wahana">Wahana &amp; Jadwal</a>
      <a href="#paket">Paket &amp; Harga</a>
      <a href="#galeri">Galeri &amp; Video</a>
      <a href="#reservasi">Reservasi &amp; Cek Booking</a>
      <a href="kelola.php">Panel Kelola CRUD</a>
    </nav>
  </aside>

  <main id="main-content" tabindex="-1">
    <?php if ($dbError !== null): ?>
      <div class="container" style="padding-top: 1.5rem;">
        <div class="alert alert-error" role="alert">
          <h2>Koneksi database MySQL memerlukan penyiapan</h2>
          <p><?= e($dbError) ?></p>
          <div style="margin-top: 0.9rem; display: flex; flex-wrap: wrap; gap: 0.65rem;">
            <a href="setup.php" class="btn btn-primary btn-sm">Inisialisasi Database Sekarang</a>
            <a href="index.php" class="btn btn-outline btn-sm">Muat Ulang Halaman</a>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <section class="hero-section" id="beranda">
      <div class="container hero-grid">
        <div class="hero-copy">
          <h1>Wisata edukasi satwa laut di Samudra Ancol</h1>
          <p>
            Kenali kehidupan lumba-lumba, singa laut, dan penguin melalui pertunjukan edukatif serta area akuarium keluarga di kawasan Taman Impian Jaya Ancol, Jakarta Utara.
          </p>
          <div class="hero-actions">
            <a href="#paket" class="btn btn-primary">Lihat Harga Paket</a>
            <a href="#reservasi" class="btn btn-outline">Hitung Estimasi Tiket</a>
          </div>

          <dl class="hero-facts">
            <div class="hero-fact-item">
              <dt>Lokasi Kawasan</dt>
              <dd>Taman Impian Jaya Ancol, Jakarta Utara</dd>
            </div>
            <div class="hero-fact-item">
              <dt>Kategori Wisata</dt>
              <dd>Edukasi dan rekreasi keluarga</dd>
            </div>
            <div class="hero-fact-item">
              <dt>Paket Aktif di Database</dt>
              <dd class="tabular"><?= count($packages) ?> pilihan paket terdaftar</dd>
            </div>
          </dl>
        </div>

        <div class="hero-media">
          <figure class="hero-frame" style="margin: 0 0 0 auto;">
            <img
              src="images/gambar-01.jpg"
              alt="Gerbang masuk utama Ocean Dream Samudra Ancol"
              width="900"
              height="1200"
              fetchpriority="high"
            >
            <figcaption class="hero-caption">
              <span>Gerbang Ocean Dream Samudra</span>
              <span>01 / 06</span>
            </figcaption>
          </figure>
        </div>
      </div>
    </section>

    <div class="container" aria-hidden="true">
      <div class="tide-rule">
        <svg width="36" height="10" viewBox="0 0 36 10" fill="none" stroke="currentColor" stroke-width="1.6">
          <path d="M1 5C6 1 12 1 18 5C24 9 30 9 35 5"></path>
        </svg>
      </div>
    </div>

    <section class="section-pad" id="wahana" data-reveal>
      <div class="container wahana-layout">
        <div class="wahana-aside">
          <span class="section-label">Wahana &amp; Jadwal Pertunjukan</span>
          <h2>Pertunjukan edukatif sepanjang hari kunjungan</h2>
          <p class="section-lead">
            Setiap atraksi memperkenalkan perilaku dan konservasi satwa laut secara langsung. Jam pertunjukan di samping adalah data contoh simulasi yang dapat diperbarui melalui panel kelola, dan jadwal resmi mengikuti kebijakan pengelola Ancol.
          </p>

          <figure class="wahana-photo-wrap" style="margin: 1.5rem 0 0;">
            <img
              src="images/gambar-02.jpg"
              alt="Lumba-lumba melompat di kolam pertunjukan Ocean Dream Samudra"
              width="675"
              height="1200"
              loading="lazy"
            >
            <figcaption>Dokumentasi pertunjukan lumba-lumba di pentas utama Ocean Dream Samudra.</figcaption>
          </figure>
        </div>

        <div class="wahana-list-wrap">
          <div class="wahana-header-bar">
            <div class="segmented-control" role="group" aria-label="Pilih jadwal hari kunjungan">
              <button type="button" class="segmented-btn" data-day-toggle="weekday" aria-pressed="true">Hari Kerja (Weekday)</button>
              <button type="button" class="segmented-btn" data-day-toggle="weekend" aria-pressed="false">Akhir Pekan (Weekend)</button>
            </div>
            <a href="kelola.php?tab=jadwal" class="btn btn-outline btn-sm">Ubah Jadwal</a>
          </div>

          <?php if (empty($showtimes)): ?>
            <div class="state-box">
              <h3>Belum ada jadwal pertunjukan aktif</h3>
              <p>Tambahkan jadwal wahana baru melalui panel pengelolaan agar pengunjung dapat melihat jam pertunjukan di sini.</p>
              <a href="kelola.php?tab=jadwal" class="btn btn-secondary btn-sm">Tambah Jadwal di Panel Kelola</a>
            </div>
          <?php else: ?>
            <ol class="wahana-list">
              <?php foreach ($showtimes as $i => $show): ?>
                <li
                  class="wahana-row"
                  data-showtime-row
                  data-weekday="<?= e($show['jam_weekday']) ?>"
                  data-weekend="<?= e($show['jam_weekend']) ?>"
                >
                  <span class="wahana-index"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                  <div class="wahana-main">
                    <h3><?= e($show['nama_wahana']) ?></h3>
                    <p><?= e($show['deskripsi']) ?></p>
                    <div class="wahana-meta">
                      <span><strong>Kategori:</strong> <?= e($show['kategori']) ?></span>
                      <span><strong>Area:</strong> <?= e($show['lokasi_area']) ?></span>
                    </div>
                  </div>
                  <div class="wahana-time-box">
                    <span class="wahana-time-label" data-showtime-label>Jadwal Hari Kerja</span>
                    <span class="wahana-time-val" data-showtime-value><?= e($show['jam_weekday']) ?></span>
                  </div>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section class="section-pad band-sand" id="paket" data-reveal>
      <div class="container">
        <div class="paket-top">
          <div>
            <span class="section-label">Pilihan Kunjungan &amp; Harga Paket</span>
            <h2>Paket wisata Ocean Dream Samudra</h2>
            <p class="section-lead">
              Bandingkan tarif hari kerja dan akhir pekan, saring sesuai kebutuhan rombongan, lalu pilih paket untuk langsung menghitung estimasi biaya kunjungan.
            </p>
          </div>
          <a href="kelola.php?tab=paket" class="btn btn-outline">Kelola Data Paket (CRUD)</a>
        </div>

        <div class="notice-bar" style="margin-bottom: 1.25rem;">
          <span>
            <strong>Catatan data contoh:</strong> Harga paket di bawah ini adalah data simulasi di database MySQL agar fitur CRUD dan kalkulator dapat langsung diuji. Tarif resmi mengikuti pengumuman pengelola Ancol.
          </span>
          <a href="kelola.php?tab=paket">Edit harga sekarang</a>
        </div>

        <div class="controls-bar">
          <div class="segmented-control" role="group" aria-label="Pilih tampilan tarif paket">
            <button type="button" class="segmented-btn" data-day-toggle="weekday" aria-pressed="true">Tarif Hari Kerja</button>
            <button type="button" class="segmented-btn" data-day-toggle="weekend" aria-pressed="false">Tarif Akhir Pekan</button>
          </div>

          <div class="filter-row">
            <div class="filter-pills" role="group" aria-label="Filter kategori paket">
              <button type="button" class="chip-btn" data-category-filter="semua" aria-pressed="true">Semua</button>
              <?php foreach ($categories as $cat): ?>
                <button type="button" class="chip-btn" data-category-filter="<?= e($cat) ?>" aria-pressed="false"><?= e($cat) ?></button>
              <?php endforeach; ?>
            </div>

            <div class="search-field">
              <label for="paket-search" class="sr-only">Cari paket wisata</label>
              <input
                type="search"
                id="paket-search"
                placeholder="Cari paket atau fasilitas..."
                autocomplete="off"
              >
            </div>
          </div>
        </div>

        <div class="results-meta">
          <span id="paket-count-label" aria-live="polite">
            Menampilkan <?= count($packages) ?> paket aktif (tarif hari kerja)
          </span>
          <a href="api/export_paket.php" style="font-weight: 600; color: var(--teal-text); text-decoration: underline;">Unduh daftar paket (.CSV)</a>
        </div>

        <div id="paket-state-region" <?= empty($packages) ? '' : 'hidden' ?>>
          <?php if (empty($packages) && $dbError === null): ?>
            <div class="state-box">
              <h3>Belum ada paket wisata aktif</h3>
              <p>Semua paket sedang nonaktif atau database belum memiliki paket. Tambahkan paket baru lewat panel kelola.</p>
              <a href="kelola.php?tab=paket" class="btn btn-primary btn-sm">Tambah Paket Wisata</a>
            </div>
          <?php endif; ?>
        </div>

        <div class="paket-grid" id="paket-grid">
          <?php foreach ($packages as $pkg): ?>
            <?php
              $imgPath = safe_image_path($pkg['gambar']);
              [$imgW, $imgH] = image_dimensions($imgPath);
              $facilities = parse_facilities($pkg['fasilitas']);
              $isFeatured = (int) $pkg['is_unggulan'] === 1;
            ?>
            <article
              class="paket-card <?= $isFeatured ? 'is-featured' : '' ?>"
              data-paket-card
              data-weekday="<?= (int) $pkg['harga_weekday'] ?>"
              data-weekend="<?= (int) $pkg['harga_weekend'] ?>"
              data-min="<?= (int) $pkg['min_pengunjung'] ?>"
            >
              <div class="paket-media">
                <img
                  src="<?= e($imgPath) ?>"
                  alt="<?= e($pkg['nama_paket']) ?>"
                  width="<?= $imgW ?>"
                  height="<?= $imgH ?>"
                  loading="lazy"
                >
              </div>
              <div class="paket-body">
                <div class="paket-tags">
                  <span class="tag-chip"><?= e($pkg['kategori']) ?></span>
                  <?php if ($isFeatured): ?>
                    <span class="tag-chip tag-featured">Pilihan Keluarga</span>
                  <?php endif; ?>
                  <span class="tag-chip"><?= e($pkg['durasi']) ?></span>
                </div>

                <h3><?= e($pkg['nama_paket']) ?></h3>
                <p><?= e($pkg['deskripsi']) ?></p>

                <?php if (!empty($facilities)): ?>
                  <ul class="paket-facilities">
                    <?php foreach ($facilities as $item): ?>
                      <li><?= e($item) ?></li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>

                <div class="paket-pricing">
                  <div>
                    <div class="price-main" data-price-main>
                      <?= e(format_rupiah((int) $pkg['harga_weekday'])) ?>
                      <span class="price-unit">/ orang</span>
                    </div>
                    <span class="price-alt" data-price-alt>
                      Akhir pekan: <?= e(format_rupiah((int) $pkg['harga_weekend'])) ?> · Min. <?= (int) $pkg['min_pengunjung'] ?> orang
                    </span>
                  </div>
                  <button
                    type="button"
                    class="btn <?= $isFeatured ? 'btn-primary' : 'btn-secondary' ?> btn-sm"
                    data-select-paket="<?= (int) $pkg['id'] ?>"
                  >
                    Pilih Paket
                  </button>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <section class="section-pad band-dark" id="galeri" data-reveal>
      <div class="container">
        <div class="gallery-header">
          <div>
            <span class="section-label">Dokumentasi Lapangan</span>
            <h2>Galeri foto dan video kunjungan</h2>
            <p class="section-lead">
              Seluruh foto di bawah ini adalah dokumentasi kunjungan langsung di Ocean Dream Samudra. Klik foto mana saja untuk membuka pratinjau penuh.
            </p>
          </div>
          <span style="font-size: 0.875rem; color: var(--light-sea);">Gunakan tombol panah atau Escape pada pratinjau</span>
        </div>

        <div class="gallery-mosaic">
          <?php foreach ($galleryPhotos as $idx => $photo): ?>
            <button
              type="button"
              class="gallery-tile"
              data-lightbox-index="<?= $idx ?>"
              data-src="<?= e($photo['src']) ?>"
              data-alt="<?= e($photo['alt']) ?>"
              data-title="<?= e($photo['title']) ?>"
              aria-label="Perbesar foto <?= e($photo['title']) ?>"
            >
              <img
                src="<?= e($photo['src']) ?>"
                alt="<?= e($photo['alt']) ?>"
                width="<?= (int) $photo['w'] ?>"
                height="<?= (int) $photo['h'] ?>"
                loading="lazy"
              >
              <span class="gallery-caption">
                <span><?= e($photo['title']) ?></span>
                <span class="gallery-num"><?= str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) ?></span>
              </span>
            </button>
          <?php endforeach; ?>
        </div>

        <div class="video-editorial">
          <a
            href="https://youtu.be/-8q8eUv1FOE?si=3Tchim1ji5wApN_X"
            target="_blank"
            rel="noopener noreferrer"
            class="video-poster-link"
            aria-label="Tonton video dokumentasi Ocean Dream Samudra di YouTube (buka tab baru)"
          >
            <img
              src="images/gambar-06.jpg"
              alt="Cuplikan atraksi lumba-lumba Ocean Dream Samudra"
              width="900"
              height="1200"
              loading="lazy"
            >
            <span class="video-play-badge">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <polygon points="6,4 20,12 6,20"></polygon>
              </svg>
              <span>Putar Video di YouTube</span>
            </span>
          </a>

          <div>
            <span class="section-label">Video Kunjungan</span>
            <h3>Suasana pertunjukan dan area wisata secara langsung</h3>
            <p class="section-lead" style="margin-bottom: 1.4rem;">
              Lihat rangkaian aktivitas pengunjung, pertunjukan lumba-lumba, dan suasana area Ocean Dream Samudra melalui video dokumentasi di kanal YouTube.
            </p>
            <a
              href="https://youtu.be/-8q8eUv1FOE?si=3Tchim1ji5wApN_X"
              target="_blank"
              rel="noopener noreferrer"
              class="btn btn-outline-dark"
            >
              Buka Video YouTube
            </a>
          </div>
        </div>
      </div>
    </section>

    <section class="section-pad" id="reservasi" data-reveal>
      <div class="container">
        <div style="margin-bottom: 1.75rem;">
          <span class="section-label">Kalkulator &amp; Reservasi Kunjungan</span>
          <h2>Hitung estimasi biaya dan simpan rencana kunjungan</h2>
          <p class="section-lead">
            Tarif otomatis menyesuaikan hari kerja (Senin sampai Jumat) atau akhir pekan (Sabtu dan Minggu) berdasarkan tanggal yang Anda pilih. Data tersimpan di tabel reservasi MySQL dan dapat dipantau melalui kode booking.
          </p>
        </div>

        <?php if (is_array($bookingReceipt)): ?>
          <div class="receipt-card" role="region" aria-label="Ringkasan reservasi berhasil">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem;">
              <div>
                <span class="badge badge-active">Reservasi Tersimpan di MySQL</span>
                <div class="receipt-code" style="margin-top: 0.4rem;"><?= e($bookingReceipt['kode_booking']) ?></div>
              </div>
              <button type="button" class="btn btn-outline btn-sm no-print" data-print-receipt>Cetak Ringkasan</button>
            </div>

            <dl class="receipt-dl">
              <div><dt>Nama Pengunjung</dt><dd><?= e($bookingReceipt['nama_pengunjung']) ?></dd></div>
              <div><dt>Kontak</dt><dd><?= e($bookingReceipt['email']) ?> · <?= e($bookingReceipt['telepon']) ?></dd></div>
              <div><dt>Paket Wisata</dt><dd><?= e($bookingReceipt['nama_paket']) ?></dd></div>
              <div>
                <dt>Tanggal Kunjungan</dt>
                <dd><?= e($bookingReceipt['tanggal_kunjungan']) ?> (<?= $bookingReceipt['tipe_hari'] === 'weekend' ? 'Akhir Pekan' : 'Hari Kerja' ?>)</dd>
              </div>
              <div><dt>Jumlah Pengunjung</dt><dd class="tabular"><?= (int) $bookingReceipt['jumlah_pengunjung'] ?> orang</dd></div>
              <div><dt>Tarif Satuan (Simulasi)</dt><dd class="tabular"><?= e(format_rupiah((int) $bookingReceipt['harga_satuan'])) ?></dd></div>
              <div><dt>Estimasi Total</dt><dd class="tabular"><?= e(format_rupiah((int) $bookingReceipt['total_harga'])) ?></dd></div>
            </dl>
            <p style="margin: 0; font-size: 0.875rem; color: var(--muted);">
              Simpan kode booking di atas untuk mengecek status di kolom Cek Booking atau kelola statusnya melalui <a href="kelola.php?tab=reservasi" style="color: var(--teal-text); text-decoration: underline; font-weight: 600;">Panel Kelola Reservasi</a>.
            </p>
          </div>
        <?php endif; ?>

        <div class="booking-grid">
          <div class="panel">
            <h3 style="margin-bottom: 1rem;">Formulir simulasi reservasi</h3>

            <?php if (!empty($bookingErrors['form'])): ?>
              <div class="alert alert-error" role="alert">
                <p><?= e($bookingErrors['form']) ?></p>
              </div>
            <?php endif; ?>

            <?php if (empty($packages)): ?>
              <div class="state-box">
                <h3>Formulir menunggu data paket</h3>
                <p>Aktifkan atau tambahkan minimal satu paket wisata di Panel Kelola agar pengunjung dapat membuat reservasi.</p>
                <a href="kelola.php?tab=paket" class="btn btn-primary btn-sm">Buka Panel Kelola</a>
              </div>
            <?php else: ?>
              <form method="post" action="index.php#reservasi" id="reservasi-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="buat_reservasi">

                <div class="form-grid">
                  <div class="field">
                    <label for="reservasi-paket-id">Pilih Paket Wisata</label>
                    <select
                      id="reservasi-paket-id"
                      name="paket_id"
                      required
                      <?= isset($bookingErrors['paket_id']) ? 'aria-invalid="true" aria-describedby="err-paket"' : '' ?>
                    >
                      <?php foreach ($packages as $pkg): ?>
                        <?php
                          $selected = ($bookingOld['paket_id'] !== '' && (int) $bookingOld['paket_id'] === (int) $pkg['id']);
                        ?>
                        <option
                          value="<?= (int) $pkg['id'] ?>"
                          data-weekday="<?= (int) $pkg['harga_weekday'] ?>"
                          data-weekend="<?= (int) $pkg['harga_weekend'] ?>"
                          data-min="<?= (int) $pkg['min_pengunjung'] ?>"
                          data-nama="<?= e($pkg['nama_paket']) ?>"
                          <?= $selected ? 'selected' : '' ?>
                        >
                          <?= e($pkg['nama_paket']) ?> (Weekday <?= e(format_rupiah((int) $pkg['harga_weekday'])) ?> / Weekend <?= e(format_rupiah((int) $pkg['harga_weekend'])) ?>)
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <?php if (isset($bookingErrors['paket_id'])): ?>
                      <span class="field-error" id="err-paket" role="alert"><?= e($bookingErrors['paket_id']) ?></span>
                    <?php endif; ?>
                  </div>

                  <div class="form-grid form-grid-2">
                    <div class="field">
                      <label for="reservasi-tanggal">Tanggal Kunjungan</label>
                      <input
                        type="date"
                        id="reservasi-tanggal"
                        name="tanggal_kunjungan"
                        min="<?= e(date('Y-m-d')) ?>"
                        value="<?= e($bookingOld['tanggal_kunjungan']) ?>"
                        required
                        <?= isset($bookingErrors['tanggal_kunjungan']) ? 'aria-invalid="true" aria-describedby="err-tanggal"' : '' ?>
                      >
                      <?php if (isset($bookingErrors['tanggal_kunjungan'])): ?>
                        <span class="field-error" id="err-tanggal" role="alert"><?= e($bookingErrors['tanggal_kunjungan']) ?></span>
                      <?php endif; ?>
                    </div>

                    <div class="field">
                      <label for="reservasi-jumlah">Jumlah Pengunjung</label>
                      <input
                        type="number"
                        id="reservasi-jumlah"
                        name="jumlah_pengunjung"
                        min="1"
                        max="200"
                        value="<?= e($bookingOld['jumlah_pengunjung']) ?>"
                        required
                        <?= isset($bookingErrors['jumlah_pengunjung']) ? 'aria-invalid="true" aria-describedby="err-jumlah"' : '' ?>
                      >
                      <?php if (isset($bookingErrors['jumlah_pengunjung'])): ?>
                        <span class="field-error" id="err-jumlah" role="alert"><?= e($bookingErrors['jumlah_pengunjung']) ?></span>
                      <?php endif; ?>
                    </div>
                  </div>

                  <div class="calc-summary" aria-live="polite">
                    <div class="calc-row">
                      <span>Kategori hari</span>
                      <span id="calc-tarif-label">Hari Kerja (Senin-Jumat)</span>
                    </div>
                    <div class="calc-row">
                      <span>Tarif satuan (simulasi)</span>
                      <span id="calc-harga-satuan" class="tabular">Rp 0</span>
                    </div>
                    <div class="calc-row">
                      <span>Jumlah pengunjung</span>
                      <span id="calc-jumlah-text" class="tabular">1 orang</span>
                    </div>
                    <div class="calc-row calc-total">
                      <span>Estimasi Total</span>
                      <strong id="calc-total" class="tabular">Rp 0</strong>
                    </div>
                    <div id="calc-min-warning" class="calc-warning" hidden></div>
                  </div>

                  <div class="field">
                    <label for="reservasi-nama">Nama Pengunjung</label>
                    <input
                      type="text"
                      id="reservasi-nama"
                      name="nama_pengunjung"
                      placeholder="Nama lengkap Anda"
                      autocomplete="name"
                      value="<?= e($bookingOld['nama_pengunjung']) ?>"
                      required
                      <?= isset($bookingErrors['nama_pengunjung']) ? 'aria-invalid="true" aria-describedby="err-nama"' : '' ?>
                    >
                    <?php if (isset($bookingErrors['nama_pengunjung'])): ?>
                      <span class="field-error" id="err-nama" role="alert"><?= e($bookingErrors['nama_pengunjung']) ?></span>
                    <?php endif; ?>
                  </div>

                  <div class="form-grid form-grid-2">
                    <div class="field">
                      <label for="reservasi-email">Alamat Email</label>
                      <input
                        type="email"
                        id="reservasi-email"
                        name="email"
                        placeholder="nama@contoh.com"
                        autocomplete="email"
                        value="<?= e($bookingOld['email']) ?>"
                        required
                        <?= isset($bookingErrors['email']) ? 'aria-invalid="true" aria-describedby="err-email"' : '' ?>
                      >
                      <?php if (isset($bookingErrors['email'])): ?>
                        <span class="field-error" id="err-email" role="alert"><?= e($bookingErrors['email']) ?></span>
                      <?php endif; ?>
                    </div>

                    <div class="field">
                      <label for="reservasi-telepon">Nomor Telepon / WhatsApp</label>
                      <input
                        type="tel"
                        id="reservasi-telepon"
                        name="telepon"
                        placeholder="08xxxxxxxxxx"
                        autocomplete="tel"
                        value="<?= e($bookingOld['telepon']) ?>"
                        required
                        <?= isset($bookingErrors['telepon']) ? 'aria-invalid="true" aria-describedby="err-telepon"' : '' ?>
                      >
                      <?php if (isset($bookingErrors['telepon'])): ?>
                        <span class="field-error" id="err-telepon" role="alert"><?= e($bookingErrors['telepon']) ?></span>
                      <?php endif; ?>
                    </div>
                  </div>

                  <div class="field">
                    <label for="reservasi-catatan">Catatan Kunjungan (Opsional)</label>
                    <textarea
                      id="reservasi-catatan"
                      name="catatan"
                      rows="3"
                      placeholder="Tulis kebutuhan rombongan atau rencana jam kedatangan..."
                    ><?= e($bookingOld['catatan']) ?></textarea>
                  </div>

                  <div>
                    <button type="submit" id="reservasi-submit" class="btn btn-primary">Simpan Reservasi Kunjungan</button>
                  </div>
                </div>
              </form>
            <?php endif; ?>
          </div>

          <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="panel">
              <h3>Cek status kode booking</h3>
              <p style="margin: 0.45rem 0 1rem; color: var(--muted); font-size: 0.925rem;">
                Sudah menyimpan reservasi? Masukkan kode booking Anda untuk melihat ringkasan dan status terbaru langsung dari database.
              </p>

              <form id="lookup-form" novalidate>
                <div class="field">
                  <label for="lookup-kode">Kode Booking</label>
                  <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <input
                      type="text"
                      id="lookup-kode"
                      name="kode"
                      placeholder="Contoh: ODS-20261228-AB12"
                      style="flex: 1 1 180px;"
                    >
                    <button type="submit" class="btn btn-secondary btn-sm">Periksa</button>
                  </div>
                </div>
              </form>

              <div id="lookup-result" class="lookup-result" aria-live="polite"></div>
            </div>

            <div class="panel panel-sand">
              <h3>Informasi resmi destinasi</h3>
              <ul class="info-list">
                <li>
                  <strong>Destinasi</strong>
                  Ocean Dream Samudra Ancol
                </li>
                <li>
                  <strong>Alamat Kawasan</strong>
                  Kawasan Taman Impian Jaya Ancol, Jakarta Utara
                </li>
                <li>
                  <strong>Catatan Operasional</strong>
                  Ketersediaan wahana, jadwal pertunjukan, dan ketentuan tiket resmi mengikuti kebijakan pengelola Ancol.
                </li>
              </ul>
              <div style="margin-top: 1.15rem;">
                <a
                  href="https://www.ancol.com/"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="btn btn-outline btn-sm"
                >
                  Kunjungi Website Resmi Ancol
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <dialog id="gallery-dialog" class="lightbox-dialog" aria-labelledby="lightbox-title">
    <div class="lightbox-shell">
      <div class="lightbox-bar">
        <strong id="lightbox-title">Dokumentasi Foto</strong>
        <button type="button" id="lightbox-close" class="btn btn-outline-dark btn-sm">Tutup</button>
      </div>
      <div class="lightbox-stage">
        <img id="lightbox-img" src="images/gambar-01.jpg" alt="Pratinjau foto galeri" width="900" height="1200">
      </div>
      <div class="lightbox-foot">
        <span id="lightbox-counter" class="tabular">1 / 6</span>
        <div class="lightbox-controls">
          <button type="button" id="lightbox-prev" class="btn btn-outline-dark btn-sm">Sebelumnya</button>
          <button type="button" id="lightbox-next" class="btn btn-outline-dark btn-sm">Berikutnya</button>
        </div>
      </div>
    </div>
  </dialog>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <div class="footer-brand">Ocean Dream Samudra Ancol</div>
          <p class="footer-note">
            Website promosi dan pengelolaan paket wisata edukasi satwa laut berbasis PHP dan MySQL XAMPP. Foto menggunakan dokumentasi kunjungan asli.
          </p>
        </div>

        <ul class="footer-links" aria-label="Tautan kaki halaman">
          <li><a href="#beranda">Beranda</a></li>
          <li><a href="#wahana">Wahana</a></li>
          <li><a href="#paket">Paket &amp; Harga</a></li>
          <li><a href="#galeri">Galeri</a></li>
          <li><a href="#reservasi">Reservasi</a></li>
          <li><a href="kelola.php">Kelola CRUD</a></li>
        </ul>
      </div>

      <div class="footer-bottom">
        <span>Dikembangkan oleh Adit Putra Arfiana (NPM 2514101072), Universitas Majalengka.</span>
        <span>PHP + MySQL XAMPP · Ocean Dream Samudra Project</span>
      </div>
    </div>
  </footer>
</body>
</html>
