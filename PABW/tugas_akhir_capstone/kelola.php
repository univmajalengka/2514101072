<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

$dbError = null;
$pdo = get_db($dbError);

$allowedTabs = ['paket', 'jadwal', 'reservasi'];
$activeTab = (string) ($_GET['tab'] ?? 'paket');
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'paket';
}

$formErrors = [];
$stockImages = stock_images();

function unique_paket_slug(PDO $pdo, string $name, ?int $ignoreId = null): string
{
    $base = slugify($name);
    $candidate = $base;
    $suffix = 2;

    while (true) {
        if ($ignoreId !== null) {
            $stmt = $pdo->prepare('SELECT id FROM paket_wisata WHERE slug = ? AND id <> ? LIMIT 1');
            $stmt->execute([$candidate, $ignoreId]);
        } else {
            $stmt = $pdo->prepare('SELECT id FROM paket_wisata WHERE slug = ? LIMIT 1');
            $stmt->execute([$candidate]);
        }
        if (!$stmt->fetch()) {
            return $candidate;
        }
        $candidate = $base . '-' . $suffix;
        $suffix++;
    }
}

// Handle all POST CRUD mutations with CSRF protection.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Token keamanan sesi tidak valid. Muat ulang halaman lalu coba kembali.');
        header('Location: kelola.php?tab=' . urlencode($activeTab));
        exit;
    }

    if ($action === 'create_paket' || $action === 'update_paket') {
        $activeTab = 'paket';
        $editId = $action === 'update_paket' ? (int) ($_POST['id'] ?? 0) : 0;

        $nama = trim((string) ($_POST['nama_paket'] ?? ''));
        $kategori = trim((string) ($_POST['kategori'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
        $fasilitas = trim((string) ($_POST['fasilitas'] ?? ''));
        $hargaWeekdayRaw = trim((string) ($_POST['harga_weekday'] ?? ''));
        $hargaWeekendRaw = trim((string) ($_POST['harga_weekend'] ?? ''));
        $minPaxRaw = trim((string) ($_POST['min_pengunjung'] ?? '1'));
        $durasi = trim((string) ($_POST['durasi'] ?? '1 Hari Kunjungan'));
        $urutanRaw = trim((string) ($_POST['urutan'] ?? '0'));
        $status = (string) ($_POST['status'] ?? 'aktif');
        $isUnggulan = isset($_POST['is_unggulan']) ? 1 : 0;
        $gambarPilihan = trim((string) ($_POST['gambar_pilihan'] ?? 'images/gambar-03.jpg'));

        if (mb_strlen($nama) < 3) {
            $formErrors['nama_paket'] = 'Nama paket wajib diisi minimal 3 karakter.';
        }
        if (mb_strlen($kategori) < 2) {
            $formErrors['kategori'] = 'Kategori wajib diisi (contoh: Keluarga, Edukasi, Jelajah).';
        }
        if (mb_strlen($deskripsi) < 10) {
            $formErrors['deskripsi'] = 'Deskripsi singkat wajib diisi minimal 10 karakter.';
        }
        if (empty(parse_facilities($fasilitas))) {
            $formErrors['fasilitas'] = 'Tulis minimal satu fasilitas paket (satu baris per fasilitas).';
        }

        $hargaWeekday = filter_var($hargaWeekdayRaw, FILTER_VALIDATE_INT);
        $hargaWeekend = filter_var($hargaWeekendRaw, FILTER_VALIDATE_INT);
        $minPax = filter_var($minPaxRaw, FILTER_VALIDATE_INT);
        $urutan = filter_var($urutanRaw, FILTER_VALIDATE_INT);

        if ($hargaWeekday === false || $hargaWeekday < 0) {
            $formErrors['harga_weekday'] = 'Harga weekday harus berupa angka 0 atau lebih.';
        }
        if ($hargaWeekend === false || $hargaWeekend < 0) {
            $formErrors['harga_weekend'] = 'Harga weekend harus berupa angka 0 atau lebih.';
        }
        if ($minPax === false || $minPax < 1 || $minPax > 500) {
            $formErrors['min_pengunjung'] = 'Minimal pengunjung harus antara 1 sampai 500 orang.';
        }
        if ($urutan === false) {
            $urutan = 0;
        }
        if (!in_array($status, ['aktif', 'nonaktif'], true)) {
            $status = 'aktif';
        }
        if ($durasi === '') {
            $durasi = '1 Hari Kunjungan';
        }

        $uploadErr = null;
        $uploadedPath = isset($_FILES['gambar_upload'])
            ? handle_image_upload($_FILES['gambar_upload'], $uploadErr)
            : null;
        if ($uploadErr !== null) {
            $formErrors['gambar_upload'] = $uploadErr;
        }

        $finalImage = $uploadedPath ?? safe_image_path($gambarPilihan);

        if (empty($formErrors)) {
            if ($action === 'create_paket') {
                $slug = unique_paket_slug($pdo, $nama);
                $stmt = $pdo->prepare(
                    'INSERT INTO paket_wisata
                    (nama_paket, slug, kategori, deskripsi, fasilitas, harga_weekday, harga_weekend, min_pengunjung, durasi, gambar, is_unggulan, status, urutan)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $nama,
                    $slug,
                    $kategori,
                    $deskripsi,
                    $fasilitas,
                    $hargaWeekday,
                    $hargaWeekend,
                    $minPax,
                    $durasi,
                    $finalImage,
                    $isUnggulan,
                    $status,
                    $urutan,
                ]);
                set_flash('success', 'Paket "' . $nama . '" berhasil ditambahkan ke database.');
                header('Location: kelola.php?tab=paket');
                exit;
            }

            if ($action === 'update_paket' && $editId > 0) {
                $slug = unique_paket_slug($pdo, $nama, $editId);
                $stmt = $pdo->prepare(
                    'UPDATE paket_wisata
                     SET nama_paket = ?, slug = ?, kategori = ?, deskripsi = ?, fasilitas = ?,
                         harga_weekday = ?, harga_weekend = ?, min_pengunjung = ?, durasi = ?,
                         gambar = ?, is_unggulan = ?, status = ?, urutan = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $nama,
                    $slug,
                    $kategori,
                    $deskripsi,
                    $fasilitas,
                    $hargaWeekday,
                    $hargaWeekend,
                    $minPax,
                    $durasi,
                    $finalImage,
                    $isUnggulan,
                    $status,
                    $urutan,
                    $editId,
                ]);
                set_flash('success', 'Perubahan paket "' . $nama . '" berhasil disimpan.');
                header('Location: kelola.php?tab=paket');
                exit;
            }
        }
    } elseif ($action === 'toggle_paket_status') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE paket_wisata
                 SET status = IF(status = "aktif", "nonaktif", "aktif")
                 WHERE id = ?'
            );
            $stmt->execute([$id]);
            set_flash('success', 'Status tampil paket wisata berhasil diperbarui.');
        }
        header('Location: kelola.php?tab=paket');
        exit;
    } elseif ($action === 'delete_paket') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $find = $pdo->prepare('SELECT nama_paket FROM paket_wisata WHERE id = ? LIMIT 1');
            $find->execute([$id]);
            $row = $find->fetch();

            $del = $pdo->prepare('DELETE FROM paket_wisata WHERE id = ?');
            $del->execute([$id]);
            $label = $row ? $row['nama_paket'] : 'Paket';
            set_flash('success', 'Paket "' . $label . '" berhasil dihapus dari database.');
        }
        header('Location: kelola.php?tab=paket');
        exit;
    } elseif ($action === 'create_jadwal' || $action === 'update_jadwal') {
        $activeTab = 'jadwal';
        $editId = $action === 'update_jadwal' ? (int) ($_POST['id'] ?? 0) : 0;

        $namaWahana = trim((string) ($_POST['nama_wahana'] ?? ''));
        $kategori = trim((string) ($_POST['kategori'] ?? ''));
        $jamWeekday = trim((string) ($_POST['jam_weekday'] ?? ''));
        $jamWeekend = trim((string) ($_POST['jam_weekend'] ?? ''));
        $lokasiArea = trim((string) ($_POST['lokasi_area'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
        $status = (string) ($_POST['status'] ?? 'aktif');
        $urutan = filter_var($_POST['urutan'] ?? '0', FILTER_VALIDATE_INT);

        if (mb_strlen($namaWahana) < 3) {
            $formErrors['nama_wahana'] = 'Nama wahana wajib diisi minimal 3 karakter.';
        }
        if ($kategori === '') {
            $formErrors['kategori'] = 'Kategori wahana wajib diisi.';
        }
        if ($jamWeekday === '') {
            $formErrors['jam_weekday'] = 'Jam pertunjukan hari kerja wajib diisi.';
        }
        if ($jamWeekend === '') {
            $formErrors['jam_weekend'] = 'Jam pertunjukan akhir pekan wajib diisi.';
        }
        if ($lokasiArea === '') {
            $formErrors['lokasi_area'] = 'Lokasi area wahana wajib diisi.';
        }
        if (mb_strlen($deskripsi) < 10) {
            $formErrors['deskripsi'] = 'Deskripsi wahana wajib diisi minimal 10 karakter.';
        }
        if (!in_array($status, ['aktif', 'nonaktif'], true)) {
            $status = 'aktif';
        }
        if ($urutan === false) {
            $urutan = 0;
        }

        if (empty($formErrors)) {
            if ($action === 'create_jadwal') {
                $stmt = $pdo->prepare(
                    'INSERT INTO jadwal_pertunjukan
                    (nama_wahana, kategori, jam_weekday, jam_weekend, lokasi_area, deskripsi, status, urutan)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $namaWahana,
                    $kategori,
                    $jamWeekday,
                    $jamWeekend,
                    $lokasiArea,
                    $deskripsi,
                    $status,
                    $urutan,
                ]);
                set_flash('success', 'Jadwal "' . $namaWahana . '" berhasil ditambahkan.');
                header('Location: kelola.php?tab=jadwal');
                exit;
            }

            if ($action === 'update_jadwal' && $editId > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE jadwal_pertunjukan
                     SET nama_wahana = ?, kategori = ?, jam_weekday = ?, jam_weekend = ?,
                         lokasi_area = ?, deskripsi = ?, status = ?, urutan = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $namaWahana,
                    $kategori,
                    $jamWeekday,
                    $jamWeekend,
                    $lokasiArea,
                    $deskripsi,
                    $status,
                    $urutan,
                    $editId,
                ]);
                set_flash('success', 'Jadwal "' . $namaWahana . '" berhasil diperbarui.');
                header('Location: kelola.php?tab=jadwal');
                exit;
            }
        }
    } elseif ($action === 'toggle_jadwal_status') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE jadwal_pertunjukan
                 SET status = IF(status = "aktif", "nonaktif", "aktif")
                 WHERE id = ?'
            );
            $stmt->execute([$id]);
            set_flash('success', 'Status jadwal pertunjukan berhasil diperbarui.');
        }
        header('Location: kelola.php?tab=jadwal');
        exit;
    } elseif ($action === 'delete_jadwal') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM jadwal_pertunjukan WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'Data jadwal pertunjukan berhasil dihapus.');
        }
        header('Location: kelola.php?tab=jadwal');
        exit;
    } elseif ($action === 'create_reservasi' || $action === 'update_reservasi') {
        $activeTab = 'reservasi';
        $editId = $action === 'update_reservasi' ? (int) ($_POST['id'] ?? 0) : 0;

        $paketId = filter_var($_POST['paket_id'] ?? '', FILTER_VALIDATE_INT);
        $namaPengunjung = trim((string) ($_POST['nama_pengunjung'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $telepon = trim((string) ($_POST['telepon'] ?? ''));
        $tanggal = trim((string) ($_POST['tanggal_kunjungan'] ?? ''));
        $jumlah = filter_var($_POST['jumlah_pengunjung'] ?? '', FILTER_VALIDATE_INT);
        $status = (string) ($_POST['status'] ?? 'menunggu');
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        if (!$paketId || $paketId < 1) {
            $formErrors['res_paket_id'] = 'Pilih salah satu paket wisata.';
        }
        if (mb_strlen($namaPengunjung) < 3) {
            $formErrors['res_nama'] = 'Nama pengunjung minimal 3 karakter.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $formErrors['res_email'] = 'Masukkan alamat email yang valid.';
        }
        if (!preg_match('/^[0-9+\s-]{8,20}$/', $telepon)) {
            $formErrors['res_telepon'] = 'Masukkan nomor telepon aktif (8 sampai 20 digit).';
        }
        $dateObj = DateTimeImmutable::createFromFormat('Y-m-d', $tanggal);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $tanggal) {
            $formErrors['res_tanggal'] = 'Pilih tanggal kunjungan yang valid.';
        }
        if (!$jumlah || $jumlah < 1 || $jumlah > 200) {
            $formErrors['res_jumlah'] = 'Jumlah pengunjung harus antara 1 sampai 200 orang.';
        }
        if (!in_array($status, ['menunggu', 'dikonfirmasi', 'selesai', 'dibatalkan'], true)) {
            $status = 'menunggu';
        }

        $selectedPaket = null;
        if (empty($formErrors)) {
            $stmt = $pdo->prepare('SELECT * FROM paket_wisata WHERE id = ? LIMIT 1');
            $stmt->execute([$paketId]);
            $selectedPaket = $stmt->fetch() ?: null;
            if (!$selectedPaket) {
                $formErrors['res_paket_id'] = 'Paket wisata yang dipilih tidak ditemukan.';
            }
        }

        if (empty($formErrors) && $selectedPaket) {
            $dayType = detect_day_type($tanggal);
            $unitPrice = $dayType === 'weekend'
                ? (int) $selectedPaket['harga_weekend']
                : (int) $selectedPaket['harga_weekday'];
            $totalPrice = $unitPrice * (int) $jumlah;

            if ($action === 'create_reservasi') {
                $kode = generate_booking_code();
                $stmt = $pdo->prepare(
                    'INSERT INTO reservasi
                    (kode_booking, paket_id, nama_paket_snapshot, nama_pengunjung, email, telepon, tanggal_kunjungan, tipe_hari, jumlah_pengunjung, harga_satuan, total_harga, catatan, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $kode,
                    (int) $selectedPaket['id'],
                    $selectedPaket['nama_paket'],
                    $namaPengunjung,
                    $email,
                    $telepon,
                    $tanggal,
                    $dayType,
                    (int) $jumlah,
                    $unitPrice,
                    $totalPrice,
                    mb_substr($catatan, 0, 255),
                    $status,
                ]);
                set_flash('success', 'Reservasi baru ' . $kode . ' atas nama ' . $namaPengunjung . ' berhasil disimpan.');
                header('Location: kelola.php?tab=reservasi');
                exit;
            }

            if ($action === 'update_reservasi' && $editId > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE reservasi
                     SET paket_id = ?, nama_paket_snapshot = ?, nama_pengunjung = ?, email = ?, telepon = ?,
                         tanggal_kunjungan = ?, tipe_hari = ?, jumlah_pengunjung = ?, harga_satuan = ?, total_harga = ?,
                         catatan = ?, status = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    (int) $selectedPaket['id'],
                    $selectedPaket['nama_paket'],
                    $namaPengunjung,
                    $email,
                    $telepon,
                    $tanggal,
                    $dayType,
                    (int) $jumlah,
                    $unitPrice,
                    $totalPrice,
                    mb_substr($catatan, 0, 255),
                    $status,
                    $editId,
                ]);
                set_flash('success', 'Perubahan reservasi atas nama ' . $namaPengunjung . ' berhasil disimpan.');
                header('Location: kelola.php?tab=reservasi');
                exit;
            }
        }
    } elseif ($action === 'update_reservasi_status') {
        $id = (int) ($_POST['id'] ?? 0);
        $newStatus = (string) ($_POST['status'] ?? '');
        if ($id > 0 && in_array($newStatus, ['menunggu', 'dikonfirmasi', 'selesai', 'dibatalkan'], true)) {
            $stmt = $pdo->prepare('UPDATE reservasi SET status = ? WHERE id = ?');
            $stmt->execute([$newStatus, $id]);
            set_flash('success', 'Status reservasi berhasil diperbarui menjadi ' . $newStatus . '.');
        }
        header('Location: kelola.php?tab=reservasi');
        exit;
    } elseif ($action === 'delete_reservasi') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM reservasi WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'Data reservasi berhasil dihapus.');
        }
        header('Location: kelola.php?tab=reservasi');
        exit;
    }
}

// Fetch summary counts and active tab data from MySQL.
$counts = [
    'paket_total' => 0,
    'paket_aktif' => 0,
    'jadwal_total' => 0,
    'reservasi_total' => 0,
];

$paketList = [];
$paketCategories = [];
$editingPaket = null;

$jadwalList = [];
$editingJadwal = null;

$reservasiList = [];
$editingReservasi = null;
$allPaketOptions = [];

$searchQuery = trim((string) ($_GET['q'] ?? ''));
$filterKategori = trim((string) ($_GET['kategori'] ?? ''));
$filterStatus = trim((string) ($_GET['status'] ?? ''));
$sortOption = (string) ($_GET['sort'] ?? 'urutan');

if ($pdo) {
    try {
        $counts['paket_total'] = (int) $pdo->query('SELECT COUNT(*) FROM paket_wisata')->fetchColumn();
        $counts['paket_aktif'] = (int) $pdo->query('SELECT COUNT(*) FROM paket_wisata WHERE status = "aktif"')->fetchColumn();
        $counts['jadwal_total'] = (int) $pdo->query('SELECT COUNT(*) FROM jadwal_pertunjukan')->fetchColumn();
        $counts['reservasi_total'] = (int) $pdo->query('SELECT COUNT(*) FROM reservasi')->fetchColumn();

        if ($activeTab === 'paket') {
            $paketCategories = $pdo->query('SELECT DISTINCT kategori FROM paket_wisata ORDER BY kategori ASC')->fetchAll(PDO::FETCH_COLUMN);

            $editId = (int) ($_GET['edit'] ?? 0);
            if ($editId > 0) {
                $stmt = $pdo->prepare('SELECT * FROM paket_wisata WHERE id = ? LIMIT 1');
                $stmt->execute([$editId]);
                $editingPaket = $stmt->fetch() ?: null;
            }

            $sql = 'SELECT * FROM paket_wisata WHERE 1=1';
            $params = [];
            if ($searchQuery !== '') {
                $sql .= ' AND (nama_paket LIKE ? OR kategori LIKE ? OR deskripsi LIKE ? OR fasilitas LIKE ?)';
                $like = '%' . $searchQuery . '%';
                array_push($params, $like, $like, $like, $like);
            }
            if ($filterKategori !== '') {
                $sql .= ' AND kategori = ?';
                $params[] = $filterKategori;
            }
            if (in_array($filterStatus, ['aktif', 'nonaktif'], true)) {
                $sql .= ' AND status = ?';
                $params[] = $filterStatus;
            }

            $orderBy = match ($sortOption) {
                'weekday_asc' => 'harga_weekday ASC, id ASC',
                'weekday_desc' => 'harga_weekday DESC, id ASC',
                'terbaru' => 'id DESC',
                default => 'urutan ASC, id ASC',
            };
            $sql .= ' ORDER BY ' . $orderBy;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $paketList = $stmt->fetchAll();
        } elseif ($activeTab === 'jadwal') {
            $editId = (int) ($_GET['edit'] ?? 0);
            if ($editId > 0) {
                $stmt = $pdo->prepare('SELECT * FROM jadwal_pertunjukan WHERE id = ? LIMIT 1');
                $stmt->execute([$editId]);
                $editingJadwal = $stmt->fetch() ?: null;
            }

            $sql = 'SELECT * FROM jadwal_pertunjukan WHERE 1=1';
            $params = [];
            if ($searchQuery !== '') {
                $sql .= ' AND (nama_wahana LIKE ? OR kategori LIKE ? OR lokasi_area LIKE ?)';
                $like = '%' . $searchQuery . '%';
                array_push($params, $like, $like, $like);
            }
            if (in_array($filterStatus, ['aktif', 'nonaktif'], true)) {
                $sql .= ' AND status = ?';
                $params[] = $filterStatus;
            }
            $sql .= ' ORDER BY urutan ASC, id ASC';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $jadwalList = $stmt->fetchAll();
        } elseif ($activeTab === 'reservasi') {
            $allPaketOptions = $pdo->query('SELECT id, nama_paket, harga_weekday, harga_weekend, min_pengunjung FROM paket_wisata ORDER BY urutan ASC, id ASC')->fetchAll();

            $editId = (int) ($_GET['edit'] ?? 0);
            if ($editId > 0) {
                $stmt = $pdo->prepare('SELECT * FROM reservasi WHERE id = ? LIMIT 1');
                $stmt->execute([$editId]);
                $editingReservasi = $stmt->fetch() ?: null;
            }

            $sql = 'SELECT * FROM reservasi WHERE 1=1';
            $params = [];
            if ($searchQuery !== '') {
                $sql .= ' AND (kode_booking LIKE ? OR nama_pengunjung LIKE ? OR email LIKE ? OR nama_paket_snapshot LIKE ?)';
                $like = '%' . $searchQuery . '%';
                array_push($params, $like, $like, $like, $like);
            }
            if (in_array($filterStatus, ['menunggu', 'dikonfirmasi', 'selesai', 'dibatalkan'], true)) {
                $sql .= ' AND status = ?';
                $params[] = $filterStatus;
            }
            $sql .= ' ORDER BY created_at DESC, id DESC';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $reservasiList = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        $dbError = 'Tabel database belum lengkap di "' . DB_NAME . '". Jalankan Inisialisasi Database terlebih dahulu.';
    }
}

// Form values prioritize failed POST submission, then editing row, then defaults.
$paketForm = [
    'id' => $editingPaket['id'] ?? ($_POST['id'] ?? 0),
    'nama_paket' => $_POST['nama_paket'] ?? ($editingPaket['nama_paket'] ?? ''),
    'kategori' => $_POST['kategori'] ?? ($editingPaket['kategori'] ?? 'Keluarga'),
    'deskripsi' => $_POST['deskripsi'] ?? ($editingPaket['deskripsi'] ?? ''),
    'fasilitas' => $_POST['fasilitas'] ?? ($editingPaket['fasilitas'] ?? ''),
    'harga_weekday' => $_POST['harga_weekday'] ?? ($editingPaket['harga_weekday'] ?? ''),
    'harga_weekend' => $_POST['harga_weekend'] ?? ($editingPaket['harga_weekend'] ?? ''),
    'min_pengunjung' => $_POST['min_pengunjung'] ?? ($editingPaket['min_pengunjung'] ?? '1'),
    'durasi' => $_POST['durasi'] ?? ($editingPaket['durasi'] ?? '1 Hari Kunjungan'),
    'gambar' => $_POST['gambar_pilihan'] ?? ($editingPaket['gambar'] ?? 'images/gambar-03.jpg'),
    'is_unggulan' => isset($_POST['action']) ? (isset($_POST['is_unggulan']) ? 1 : 0) : (int) ($editingPaket['is_unggulan'] ?? 0),
    'status' => $_POST['status'] ?? ($editingPaket['status'] ?? 'aktif'),
    'urutan' => $_POST['urutan'] ?? ($editingPaket['urutan'] ?? '0'),
];
$isEditingPaket = $editingPaket !== null || (($_POST['action'] ?? '') === 'update_paket' && (int) ($paketForm['id'] ?? 0) > 0);

$jadwalForm = [
    'id' => $editingJadwal['id'] ?? ($_POST['id'] ?? 0),
    'nama_wahana' => $_POST['nama_wahana'] ?? ($editingJadwal['nama_wahana'] ?? ''),
    'kategori' => $_POST['kategori'] ?? ($editingJadwal['kategori'] ?? 'Pertunjukan Satwa'),
    'jam_weekday' => $_POST['jam_weekday'] ?? ($editingJadwal['jam_weekday'] ?? ''),
    'jam_weekend' => $_POST['jam_weekend'] ?? ($editingJadwal['jam_weekend'] ?? ''),
    'lokasi_area' => $_POST['lokasi_area'] ?? ($editingJadwal['lokasi_area'] ?? ''),
    'deskripsi' => $_POST['deskripsi'] ?? ($editingJadwal['deskripsi'] ?? ''),
    'status' => $_POST['status'] ?? ($editingJadwal['status'] ?? 'aktif'),
    'urutan' => $_POST['urutan'] ?? ($editingJadwal['urutan'] ?? '0'),
];
$isEditingJadwal = $editingJadwal !== null || (($_POST['action'] ?? '') === 'update_jadwal' && (int) ($jadwalForm['id'] ?? 0) > 0);

$resPosted = in_array((string) ($_POST['action'] ?? ''), ['create_reservasi', 'update_reservasi'], true);
$reservasiForm = [
    'id' => $editingReservasi['id'] ?? ($resPosted ? ($_POST['id'] ?? 0) : 0),
    'kode_booking' => $editingReservasi['kode_booking'] ?? '',
    'paket_id' => $resPosted ? ($_POST['paket_id'] ?? '') : ($editingReservasi['paket_id'] ?? ''),
    'nama_pengunjung' => $resPosted ? ($_POST['nama_pengunjung'] ?? '') : ($editingReservasi['nama_pengunjung'] ?? ''),
    'email' => $resPosted ? ($_POST['email'] ?? '') : ($editingReservasi['email'] ?? ''),
    'telepon' => $resPosted ? ($_POST['telepon'] ?? '') : ($editingReservasi['telepon'] ?? ''),
    'tanggal_kunjungan' => $resPosted ? ($_POST['tanggal_kunjungan'] ?? '') : ($editingReservasi['tanggal_kunjungan'] ?? date('Y-m-d', strtotime('+1 day'))),
    'jumlah_pengunjung' => $resPosted ? ($_POST['jumlah_pengunjung'] ?? '2') : ($editingReservasi['jumlah_pengunjung'] ?? '2'),
    'status' => $resPosted ? ($_POST['status'] ?? 'menunggu') : ($editingReservasi['status'] ?? 'menunggu'),
    'catatan' => $resPosted ? ($_POST['catatan'] ?? '') : ($editingReservasi['catatan'] ?? ''),
];
$isEditingReservasi = $editingReservasi !== null || (($_POST['action'] ?? '') === 'update_reservasi' && (int) ($reservasiForm['id'] ?? 0) > 0);

$flash = get_flash();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel Kelola CRUD | Ocean Dream Samudra Ancol</title>
  <meta name="description" content="Panel pengelolaan CRUD paket wisata, harga weekday/weekend, jadwal pertunjukan, dan reservasi Ocean Dream Samudra Ancol.">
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
        <span class="brand-sub">Panel Kelola Data (CRUD)</span>
      </a>

      <nav class="desktop-nav" aria-label="Navigasi panel kelola">
        <a href="kelola.php?tab=paket" <?= $activeTab === 'paket' ? 'aria-current="page"' : '' ?>>Paket Wisata</a>
        <a href="kelola.php?tab=jadwal" <?= $activeTab === 'jadwal' ? 'aria-current="page"' : '' ?>>Jadwal Wahana</a>
        <a href="kelola.php?tab=reservasi" <?= $activeTab === 'reservasi' ? 'aria-current="page"' : '' ?>>Reservasi</a>
        <a href="setup.php">Status Database</a>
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
        <a href="index.php" class="btn btn-outline btn-sm nav-manage-link">Lihat Website Publik</a>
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
  <aside id="mobile-drawer" class="mobile-drawer" aria-label="Menu navigasi panel kelola" hidden>
    <div class="drawer-header">
      <span class="brand-title">Panel Kelola</span>
      <button type="button" id="mobile-drawer-close" class="btn btn-outline btn-sm">Tutup</button>
    </div>
    <nav class="drawer-nav" aria-label="Tautan panel kelola">
      <a href="kelola.php?tab=paket">CRUD Paket Wisata</a>
      <a href="kelola.php?tab=jadwal">CRUD Jadwal Wahana</a>
      <a href="kelola.php?tab=reservasi">Daftar Reservasi</a>
      <a href="setup.php">Status Database MySQL</a>
      <a href="index.php">Kembali ke Website Publik</a>
    </nav>
  </aside>

  <main id="main-content" tabindex="-1">
    <section class="console-hero">
      <div class="container">
        <div class="console-hero-row">
          <div>
            <span class="section-label">Pengelolaan Database MySQL XAMPP</span>
            <h1 style="font-size: clamp(1.75rem, 3.2vw, 2.5rem);">Kelola Paket, Harga, dan Kunjungan</h1>
          </div>
          <div style="display: flex; flex-wrap: wrap; gap: 0.6rem;">
            <a href="api/export_paket.php" class="btn btn-outline btn-sm">Ekspor Paket (.CSV)</a>
            <a href="index.php#paket" class="btn btn-secondary btn-sm">Pratinjau Halaman Publik</a>
          </div>
        </div>

        <div class="console-counts" aria-label="Ringkasan data aktual di MySQL">
          <span>Paket aktif: <strong><?= $counts['paket_aktif'] ?> / <?= $counts['paket_total'] ?></strong></span>
          <span>Jadwal pertunjukan: <strong><?= $counts['jadwal_total'] ?></strong></span>
          <span>Reservasi tersimpan: <strong><?= $counts['reservasi_total'] ?></strong></span>
        </div>

        <nav class="console-tabs" aria-label="Pilih data yang dikelola">
          <a href="kelola.php?tab=paket" class="tab-link" <?= $activeTab === 'paket' ? 'aria-current="page"' : '' ?>>
            Paket Wisata &amp; Harga (<?= $counts['paket_total'] ?>)
          </a>
          <a href="kelola.php?tab=jadwal" class="tab-link" <?= $activeTab === 'jadwal' ? 'aria-current="page"' : '' ?>>
            Jadwal Wahana (<?= $counts['jadwal_total'] ?>)
          </a>
          <a href="kelola.php?tab=reservasi" class="tab-link" <?= $activeTab === 'reservasi' ? 'aria-current="page"' : '' ?>>
            Reservasi Masuk (<?= $counts['reservasi_total'] ?>)
          </a>
        </nav>
      </div>
    </section>

    <div class="container" style="padding-top: 1.5rem;">
      <?php if ($flash !== null): ?>
        <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-error' ?>" role="status" aria-live="polite">
          <p><?= e($flash['message']) ?></p>
        </div>
      <?php endif; ?>

      <?php if ($dbError !== null): ?>
        <div class="alert alert-error" role="alert">
          <h2>Database MySQL belum siap</h2>
          <p><?= e($dbError) ?></p>
          <div style="margin-top: 0.9rem; display: flex; flex-wrap: wrap; gap: 0.6rem;">
            <a href="setup.php" class="btn btn-primary btn-sm">Inisialisasi Database Sekarang</a>
            <a href="kelola.php" class="btn btn-outline btn-sm">Muat Ulang</a>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($dbError === null && $activeTab === 'paket'): ?>
      <div class="container console-grid">
        <section class="panel" aria-labelledby="form-paket-heading">
          <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; margin-bottom: 1rem;">
            <h2 id="form-paket-heading" style="font-size: 1.35rem;">
              <?= $isEditingPaket ? 'Edit Paket Wisata' : 'Tambah Paket Baru' ?>
            </h2>
            <?php if ($isEditingPaket): ?>
              <a href="kelola.php?tab=paket" class="btn btn-outline btn-sm">Batal Edit</a>
            <?php endif; ?>
          </div>

          <form method="post" action="kelola.php?tab=paket<?= $isEditingPaket ? '&edit=' . (int) $paketForm['id'] : '' ?>" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="<?= $isEditingPaket ? 'update_paket' : 'create_paket' ?>">
            <?php if ($isEditingPaket): ?>
              <input type="hidden" name="id" value="<?= (int) $paketForm['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
              <div class="field">
                <label for="nama_paket">Nama Paket</label>
                <input
                  type="text"
                  id="nama_paket"
                  name="nama_paket"
                  placeholder="Contoh: Paket Keluarga Bahari"
                  value="<?= e((string) $paketForm['nama_paket']) ?>"
                  required
                  <?= isset($formErrors['nama_paket']) ? 'aria-invalid="true"' : '' ?>
                >
                <?php if (isset($formErrors['nama_paket'])): ?>
                  <span class="field-error" role="alert"><?= e($formErrors['nama_paket']) ?></span>
                <?php endif; ?>
              </div>

              <div class="form-grid form-grid-2">
                <div class="field">
                  <label for="kategori">Kategori</label>
                  <input
                    type="text"
                    id="kategori"
                    name="kategori"
                    list="kategori-presets"
                    placeholder="Keluarga / Edukasi / Jelajah"
                    value="<?= e((string) $paketForm['kategori']) ?>"
                    required
                    <?= isset($formErrors['kategori']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <datalist id="kategori-presets">
                    <option value="Keluarga"></option>
                    <option value="Edukasi"></option>
                    <option value="Jelajah"></option>
                    <option value="Promo"></option>
                  </datalist>
                  <?php if (isset($formErrors['kategori'])): ?>
                    <span class="field-error" role="alert"><?= e($formErrors['kategori']) ?></span>
                  <?php endif; ?>
                </div>

                <div class="field">
                  <label for="durasi">Keterangan Durasi</label>
                  <input
                    type="text"
                    id="durasi"
                    name="durasi"
                    placeholder="1 Hari Kunjungan"
                    value="<?= e((string) $paketForm['durasi']) ?>"
                  >
                </div>
              </div>

              <div class="form-grid form-grid-2">
                <div class="field">
                  <label for="harga_weekday">Harga Weekday (Rp)</label>
                  <input
                    type="number"
                    id="harga_weekday"
                    name="harga_weekday"
                    min="0"
                    step="1000"
                    placeholder="110000"
                    value="<?= e((string) $paketForm['harga_weekday']) ?>"
                    required
                    <?= isset($formErrors['harga_weekday']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <?php if (isset($formErrors['harga_weekday'])): ?>
                    <span class="field-error" role="alert"><?= e($formErrors['harga_weekday']) ?></span>
                  <?php endif; ?>
                </div>

                <div class="field">
                  <label for="harga_weekend">Harga Weekend (Rp)</label>
                  <input
                    type="number"
                    id="harga_weekend"
                    name="harga_weekend"
                    min="0"
                    step="1000"
                    placeholder="140000"
                    value="<?= e((string) $paketForm['harga_weekend']) ?>"
                    required
                    <?= isset($formErrors['harga_weekend']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <?php if (isset($formErrors['harga_weekend'])): ?>
                    <span class="field-error" role="alert"><?= e($formErrors['harga_weekend']) ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="form-grid form-grid-2">
                <div class="field">
                  <label for="min_pengunjung">Minimal Pengunjung</label>
                  <input
                    type="number"
                    id="min_pengunjung"
                    name="min_pengunjung"
                    min="1"
                    max="500"
                    value="<?= e((string) $paketForm['min_pengunjung']) ?>"
                    required
                    <?= isset($formErrors['min_pengunjung']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <?php if (isset($formErrors['min_pengunjung'])): ?>
                    <span class="field-error" role="alert"><?= e($formErrors['min_pengunjung']) ?></span>
                  <?php endif; ?>
                </div>

                <div class="field">
                  <label for="urutan">Urutan Tampil</label>
                  <input
                    type="number"
                    id="urutan"
                    name="urutan"
                    value="<?= e((string) $paketForm['urutan']) ?>"
                  >
                </div>
              </div>

              <div class="field">
                <label for="deskripsi">Deskripsi Singkat</label>
                <textarea
                  id="deskripsi"
                  name="deskripsi"
                  rows="3"
                  placeholder="Jelaskan untuk siapa paket ini dan aktivitas utamanya..."
                  required
                  <?= isset($formErrors['deskripsi']) ? 'aria-invalid="true"' : '' ?>
                ><?= e((string) $paketForm['deskripsi']) ?></textarea>
                <?php if (isset($formErrors['deskripsi'])): ?>
                  <span class="field-error" role="alert"><?= e($formErrors['deskripsi']) ?></span>
                <?php endif; ?>
              </div>

              <div class="field">
                <label for="fasilitas">Daftar Fasilitas (satu baris per poin)</label>
                <textarea
                  id="fasilitas"
                  name="fasilitas"
                  rows="4"
                  placeholder="Akses seluruh pertunjukan harian&#10;Kunjungan kolam penguin dan akuarium"
                  required
                  <?= isset($formErrors['fasilitas']) ? 'aria-invalid="true"' : '' ?>
                ><?= e((string) $paketForm['fasilitas']) ?></textarea>
                <?php if (isset($formErrors['fasilitas'])): ?>
                  <span class="field-error" role="alert"><?= e($formErrors['fasilitas']) ?></span>
                <?php endif; ?>
              </div>

              <div class="field">
                <span style="font-size: 0.9rem; font-weight: 600;">Foto Paket</span>
                <?php $currentImg = safe_image_path((string) $paketForm['gambar']); ?>
                <div class="preview-strip">
                  <img id="paket-img-preview" src="<?= e($currentImg) ?>" alt="Pratinjau foto paket" width="64" height="84">
                  <div>
                    <strong style="display: block; font-size: 0.85rem;">Foto terpilih saat ini</strong>
                    <span id="paket-img-caption" class="field-hint"><?= e($currentImg) ?></span>
                  </div>
                </div>

                <div class="image-picker-grid" role="radiogroup" aria-label="Pilih dari foto dokumentasi">
                  <?php foreach ($stockImages as $path => $meta): ?>
                    <label class="image-choice">
                      <input
                        type="radio"
                        name="gambar_pilihan"
                        value="<?= e($path) ?>"
                        data-label="<?= e($meta['label']) ?>"
                        <?= $currentImg === $path ? 'checked' : '' ?>
                      >
                      <img src="<?= e($path) ?>" alt="<?= e($meta['alt']) ?>" width="<?= (int) $meta['width'] ?>" height="<?= (int) $meta['height'] ?>" loading="lazy">
                      <span><?= e($meta['label']) ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
                <?php if (!isset($stockImages[$currentImg])): ?>
                  <input type="hidden" name="gambar_pilihan" value="<?= e($currentImg) ?>">
                <?php endif; ?>
              </div>

              <div class="field">
                <label for="gambar_upload">Atau Unggah Foto Baru (Opsional, JPG/PNG/WebP maks. 3 MB)</label>
                <input
                  type="file"
                  id="gambar_upload"
                  name="gambar_upload"
                  accept="image/jpeg,image/png,image/webp"
                  <?= isset($formErrors['gambar_upload']) ? 'aria-invalid="true"' : '' ?>
                >
                <?php if (isset($formErrors['gambar_upload'])): ?>
                  <span class="field-error" role="alert"><?= e($formErrors['gambar_upload']) ?></span>
                <?php endif; ?>
              </div>

              <div class="form-grid form-grid-2">
                <div class="field">
                  <label for="status">Status Tampil</label>
                  <select id="status" name="status">
                    <option value="aktif" <?= $paketForm['status'] === 'aktif' ? 'selected' : '' ?>>Aktif (Tampil di Publik)</option>
                    <option value="nonaktif" <?= $paketForm['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif (Disembunyikan)</option>
                  </select>
                </div>

                <div class="field" style="justify-content: flex-end;">
                  <label style="display: inline-flex; align-items: center; gap: 0.5rem; min-height: 44px;">
                    <input
                      type="checkbox"
                      name="is_unggulan"
                      value="1"
                      <?= (int) $paketForm['is_unggulan'] === 1 ? 'checked' : '' ?>
                      style="width: 18px; height: 18px; accent-color: var(--teal);"
                    >
                    <span>Tandai sebagai pilihan keluarga</span>
                  </label>
                </div>
              </div>

              <div style="display: flex; flex-wrap: wrap; gap: 0.65rem; padding-top: 0.25rem;">
                <button type="submit" class="btn btn-primary">
                  <?= $isEditingPaket ? 'Simpan Perubahan Paket' : 'Simpan Paket Baru' ?>
                </button>
                <?php if ($isEditingPaket): ?>
                  <a href="kelola.php?tab=paket" class="btn btn-outline">Batal</a>
                <?php endif; ?>
              </div>
            </div>
          </form>
        </section>

        <section aria-labelledby="daftar-paket-heading" style="min-width: 0;">
          <h2 id="daftar-paket-heading" style="font-size: 1.35rem; margin-bottom: 1rem;">Daftar Paket Wisata</h2>

          <form method="get" action="kelola.php" class="toolbar-inline">
            <input type="hidden" name="tab" value="paket">
            <div class="toolbar-filters">
              <label for="filter-q" class="sr-only">Cari paket</label>
              <input
                type="search"
                id="filter-q"
                name="q"
                placeholder="Cari nama atau fasilitas..."
                value="<?= e($searchQuery) ?>"
                style="flex: 1 1 180px;"
              >

              <label for="filter-kat" class="sr-only">Filter kategori</label>
              <select id="filter-kat" name="kategori">
                <option value="">Semua kategori</option>
                <?php foreach ($paketCategories as $cat): ?>
                  <option value="<?= e($cat) ?>" <?= $filterKategori === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>

              <label for="filter-status" class="sr-only">Filter status</label>
              <select id="filter-status" name="status">
                <option value="">Semua status</option>
                <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
              </select>

              <label for="filter-sort" class="sr-only">Urutkan</label>
              <select id="filter-sort" name="sort">
                <option value="urutan" <?= $sortOption === 'urutan' ? 'selected' : '' ?>>Urutan tampil</option>
                <option value="weekday_asc" <?= $sortOption === 'weekday_asc' ? 'selected' : '' ?>>Weekday termurah</option>
                <option value="weekday_desc" <?= $sortOption === 'weekday_desc' ? 'selected' : '' ?>>Weekday termahal</option>
                <option value="terbaru" <?= $sortOption === 'terbaru' ? 'selected' : '' ?>>Terbaru dibuat</option>
              </select>

              <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
              <?php if ($searchQuery !== '' || $filterKategori !== '' || $filterStatus !== '' || $sortOption !== 'urutan'): ?>
                <a href="kelola.php?tab=paket" class="btn btn-outline btn-sm">Reset</a>
              <?php endif; ?>
            </div>
          </form>

          <?php if (empty($paketList)): ?>
            <div class="state-box">
              <h3><?= ($searchQuery !== '' || $filterKategori !== '' || $filterStatus !== '') ? 'Tidak ada paket yang cocok dengan filter' : 'Belum ada data paket wisata' ?></h3>
              <p>
                <?= ($searchQuery !== '' || $filterKategori !== '' || $filterStatus !== '')
                  ? 'Coba ubah kata kunci pencarian atau reset filter untuk melihat seluruh paket di database.'
                  : 'Isi formulir di sebelah kiri untuk menambahkan paket wisata pertama ke MySQL.' ?>
              </p>
              <?php if ($searchQuery !== '' || $filterKategori !== '' || $filterStatus !== ''): ?>
                <a href="kelola.php?tab=paket" class="btn btn-outline btn-sm">Reset Filter</a>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <div class="data-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th scope="col">Paket Wisata</th>
                    <th scope="col">Harga Weekday / Weekend</th>
                    <th scope="col">Status</th>
                    <th scope="col">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($paketList as $pkg): ?>
                    <?php
                      $thumb = safe_image_path((string) $pkg['gambar']);
                      [$tw, $th] = image_dimensions($thumb);
                      $isActive = $pkg['status'] === 'aktif';
                    ?>
                    <tr>
                      <td data-label="Paket Wisata">
                        <div class="item-cell">
                          <img src="<?= e($thumb) ?>" alt="<?= e($pkg['nama_paket']) ?>" class="table-thumb" width="<?= $tw ?>" height="<?= $th ?>" loading="lazy">
                          <div>
                            <strong style="display: block; color: var(--ink);"><?= e($pkg['nama_paket']) ?></strong>
                            <span style="font-size: 0.82rem; color: var(--muted);">
                              <?= e($pkg['kategori']) ?> · <?= e($pkg['durasi']) ?> · Min. <?= (int) $pkg['min_pengunjung'] ?> org
                            </span>
                            <?php if ((int) $pkg['is_unggulan'] === 1): ?>
                              <div style="margin-top: 0.25rem;"><span class="tag-chip tag-featured">Pilihan Keluarga</span></div>
                            <?php endif; ?>
                          </div>
                        </div>
                      </td>
                      <td data-label="Tarif (Simulasi)" class="tabular">
                        <div><strong>Weekday:</strong> <?= e(format_rupiah((int) $pkg['harga_weekday'])) ?></div>
                        <div style="color: var(--muted); font-size: 0.875rem;"><strong>Weekend:</strong> <?= e(format_rupiah((int) $pkg['harga_weekend'])) ?></div>
                      </td>
                      <td data-label="Status">
                        <form method="post" action="kelola.php?tab=paket">
                          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                          <input type="hidden" name="action" value="toggle_paket_status">
                          <input type="hidden" name="id" value="<?= (int) $pkg['id'] ?>">
                          <button
                            type="submit"
                            class="badge <?= $isActive ? 'badge-active' : 'badge-warn' ?>"
                            style="border: 1px solid currentColor; min-height: 44px; padding-inline: 0.85rem;"
                            title="Klik untuk mengubah status aktif atau nonaktif"
                          >
                            <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                          </button>
                        </form>
                      </td>
                      <td data-label="Aksi">
                        <div class="row-actions">
                          <a href="kelola.php?tab=paket&edit=<?= (int) $pkg['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                          <button
                            type="button"
                            class="btn btn-danger btn-sm"
                            data-delete-trigger
                            data-item-id="<?= (int) $pkg['id'] ?>"
                            data-item-name="<?= e($pkg['nama_paket']) ?>"
                            data-item-action="delete_paket"
                          >
                            Hapus
                          </button>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>

    <?php elseif ($dbError === null && $activeTab === 'jadwal'): ?>
      <div class="container console-grid">
        <section class="panel" aria-labelledby="form-jadwal-heading">
          <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; margin-bottom: 1rem;">
            <h2 id="form-jadwal-heading" style="font-size: 1.35rem;">
              <?= $isEditingJadwal ? 'Edit Jadwal Wahana' : 'Tambah Jadwal Wahana' ?>
            </h2>
            <?php if ($isEditingJadwal): ?>
              <a href="kelola.php?tab=jadwal" class="btn btn-outline btn-sm">Batal Edit</a>
            <?php endif; ?>
          </div>

          <form method="post" action="kelola.php?tab=jadwal<?= $isEditingJadwal ? '&edit=' . (int) $jadwalForm['id'] : '' ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="<?= $isEditingJadwal ? 'update_jadwal' : 'create_jadwal' ?>">
            <?php if ($isEditingJadwal): ?>
              <input type="hidden" name="id" value="<?= (int) $jadwalForm['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
              <div class="field">
                <label for="nama_wahana">Nama Wahana / Pertunjukan</label>
                <input
                  type="text"
                  id="nama_wahana"
                  name="nama_wahana"
                  placeholder="Contoh: Dolphin Show"
                  value="<?= e((string) $jadwalForm['nama_wahana']) ?>"
                  required
                  <?= isset($formErrors['nama_wahana']) ? 'aria-invalid="true"' : '' ?>
                >
                <?php if (isset($formErrors['nama_wahana'])): ?>
                  <span class="field-error" role="alert"><?= e($formErrors['nama_wahana']) ?></span>
                <?php endif; ?>
              </div>

              <div class="form-grid form-grid-2">
                <div class="field">
                  <label for="jadwal_kategori">Kategori</label>
                  <input
                    type="text"
                    id="jadwal_kategori"
                    name="kategori"
                    placeholder="Pertunjukan Satwa"
                    value="<?= e((string) $jadwalForm['kategori']) ?>"
                    required
                    <?= isset($formErrors['kategori']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <?php if (isset($formErrors['kategori'])): ?>
                    <span class="field-error" role="alert"><?= e($formErrors['kategori']) ?></span>
                  <?php endif; ?>
                </div>

                <div class="field">
                  <label for="lokasi_area">Lokasi Area</label>
                  <input
                    type="text"
                    id="lokasi_area"
                    name="lokasi_area"
                    placeholder="Pentas Lumba-lumba"
                    value="<?= e((string) $jadwalForm['lokasi_area']) ?>"
                    required
                    <?= isset($formErrors['lokasi_area']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <?php if (isset($formErrors['lokasi_area'])): ?>
                    <span class="field-error" role="alert"><?= e($formErrors['lokasi_area']) ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="form-grid form-grid-2">
                <div class="field">
                  <label for="jam_weekday">Jam Hari Kerja</label>
                  <input
                    type="text"
                    id="jam_weekday"
                    name="jam_weekday"
                    placeholder="11:00, 14:30 WIB"
                    value="<?= e((string) $jadwalForm['jam_weekday']) ?>"
                    required
                    <?= isset($formErrors['jam_weekday']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <?php if (isset($formErrors['jam_weekday'])): ?>
                    <span class="field-error" role="alert"><?= e($formErrors['jam_weekday']) ?></span>
                  <?php endif; ?>
                </div>

                <div class="field">
                  <label for="jam_weekend">Jam Akhir Pekan</label>
                  <input
                    type="text"
                    id="jam_weekend"
                    name="jam_weekend"
                    placeholder="10:30, 13:30, 16:00 WIB"
                    value="<?= e((string) $jadwalForm['jam_weekend']) ?>"
                    required
                    <?= isset($formErrors['jam_weekend']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <?php if (isset($formErrors['jam_weekend'])): ?>
                    <span class="field-error" role="alert"><?= e($formErrors['jam_weekend']) ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="field">
                <label for="jadwal_deskripsi">Deskripsi Wahana</label>
                <textarea
                  id="jadwal_deskripsi"
                  name="deskripsi"
                  rows="3"
                  placeholder="Jelaskan kegiatan atau edukasi yang ditampilkan..."
                  required
                  <?= isset($formErrors['deskripsi']) ? 'aria-invalid="true"' : '' ?>
                ><?= e((string) $jadwalForm['deskripsi']) ?></textarea>
                <?php if (isset($formErrors['deskripsi'])): ?>
                  <span class="field-error" role="alert"><?= e($formErrors['deskripsi']) ?></span>
                <?php endif; ?>
              </div>

              <div class="form-grid form-grid-2">
                <div class="field">
                  <label for="jadwal_status">Status</label>
                  <select id="jadwal_status" name="status">
                    <option value="aktif" <?= $jadwalForm['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= $jadwalForm['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                  </select>
                </div>

                <div class="field">
                  <label for="jadwal_urutan">Urutan Tampil</label>
                  <input
                    type="number"
                    id="jadwal_urutan"
                    name="urutan"
                    value="<?= e((string) $jadwalForm['urutan']) ?>"
                  >
                </div>
              </div>

              <div style="display: flex; flex-wrap: wrap; gap: 0.65rem;">
                <button type="submit" class="btn btn-primary">
                  <?= $isEditingJadwal ? 'Simpan Perubahan Jadwal' : 'Simpan Jadwal Baru' ?>
                </button>
                <?php if ($isEditingJadwal): ?>
                  <a href="kelola.php?tab=jadwal" class="btn btn-outline">Batal</a>
                <?php endif; ?>
              </div>
            </div>
          </form>
        </section>

        <section aria-labelledby="daftar-jadwal-heading" style="min-width: 0;">
          <h2 id="daftar-jadwal-heading" style="font-size: 1.35rem; margin-bottom: 1rem;">Daftar Wahana &amp; Jadwal</h2>

          <form method="get" action="kelola.php" class="toolbar-inline">
            <input type="hidden" name="tab" value="jadwal">
            <div class="toolbar-filters">
              <label for="jadwal-q" class="sr-only">Cari wahana</label>
              <input type="search" id="jadwal-q" name="q" placeholder="Cari wahana atau lokasi..." value="<?= e($searchQuery) ?>" style="flex: 1 1 200px;">
              <label for="jadwal-st" class="sr-only">Filter status</label>
              <select id="jadwal-st" name="status">
                <option value="">Semua status</option>
                <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
              </select>
              <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
              <?php if ($searchQuery !== '' || $filterStatus !== ''): ?>
                <a href="kelola.php?tab=jadwal" class="btn btn-outline btn-sm">Reset</a>
              <?php endif; ?>
            </div>
          </form>

          <?php if (empty($jadwalList)): ?>
            <div class="state-box">
              <h3>Belum ada jadwal wahana yang cocok</h3>
              <p>Tambahkan jadwal baru melalui formulir di samping atau reset pencarian untuk menampilkan seluruh jadwal.</p>
            </div>
          <?php else: ?>
            <div class="data-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th scope="col">Wahana &amp; Area</th>
                    <th scope="col">Jam Pertunjukan</th>
                    <th scope="col">Status</th>
                    <th scope="col">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($jadwalList as $show): ?>
                    <?php $isActive = $show['status'] === 'aktif'; ?>
                    <tr>
                      <td data-label="Wahana">
                        <div>
                          <strong style="display: block;"><?= e($show['nama_wahana']) ?></strong>
                          <span style="font-size: 0.85rem; color: var(--muted);"><?= e($show['kategori']) ?> · <?= e($show['lokasi_area']) ?></span>
                        </div>
                      </td>
                      <td data-label="Jadwal" class="tabular">
                        <div><strong>Weekday:</strong> <?= e($show['jam_weekday']) ?></div>
                        <div style="color: var(--muted); font-size: 0.875rem;"><strong>Weekend:</strong> <?= e($show['jam_weekend']) ?></div>
                      </td>
                      <td data-label="Status">
                        <form method="post" action="kelola.php?tab=jadwal">
                          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                          <input type="hidden" name="action" value="toggle_jadwal_status">
                          <input type="hidden" name="id" value="<?= (int) $show['id'] ?>">
                          <button type="submit" class="badge <?= $isActive ? 'badge-active' : 'badge-warn' ?>" style="border: 1px solid currentColor; min-height: 44px; padding-inline: 0.85rem;">
                            <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                          </button>
                        </form>
                      </td>
                      <td data-label="Aksi">
                        <div class="row-actions">
                          <a href="kelola.php?tab=jadwal&edit=<?= (int) $show['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                          <button
                            type="button"
                            class="btn btn-danger btn-sm"
                            data-delete-trigger
                            data-item-id="<?= (int) $show['id'] ?>"
                            data-item-name="<?= e($show['nama_wahana']) ?>"
                            data-item-action="delete_jadwal"
                          >
                            Hapus
                          </button>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>

    <?php elseif ($dbError === null && $activeTab === 'reservasi'): ?>
      <div class="container console-grid">
        <section class="panel" aria-labelledby="form-reservasi-heading">
          <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; margin-bottom: 0.75rem;">
            <div>
              <h2 id="form-reservasi-heading" style="font-size: 1.35rem;">
                <?= $isEditingReservasi ? 'Edit Reservasi' : 'Catat Reservasi Baru' ?>
              </h2>
              <?php if ($isEditingReservasi && $reservasiForm['kode_booking'] !== ''): ?>
                <span class="field-hint tabular">Kode: <?= e((string) $reservasiForm['kode_booking']) ?></span>
              <?php else: ?>
                <span class="field-hint">Catat pesanan pengunjung langsung ke database MySQL.</span>
              <?php endif; ?>
            </div>
            <?php if ($isEditingReservasi): ?>
              <a href="kelola.php?tab=reservasi" class="btn btn-outline btn-sm">Batal Edit</a>
            <?php endif; ?>
          </div>

          <form method="post" action="kelola.php?tab=reservasi<?= $isEditingReservasi ? '&edit=' . (int) $reservasiForm['id'] : '' ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="<?= $isEditingReservasi ? 'update_reservasi' : 'create_reservasi' ?>">
            <?php if ($isEditingReservasi): ?>
              <input type="hidden" name="id" value="<?= (int) $reservasiForm['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
              <div class="field">
                <label for="admin_res_paket">Paket Wisata</label>
                <select id="admin_res_paket" name="paket_id" required <?= isset($formErrors['res_paket_id']) ? 'aria-invalid="true"' : '' ?>>
                  <option value="">Pilih paket wisata</option>
                  <?php foreach ($allPaketOptions as $opt): ?>
                    <option value="<?= (int) $opt['id'] ?>" <?= (int) $reservasiForm['paket_id'] === (int) $opt['id'] ? 'selected' : '' ?>>
                      <?= e($opt['nama_paket']) ?> (<?= e(format_rupiah((int) $opt['harga_weekday'])) ?> / <?= e(format_rupiah((int) $opt['harga_weekend'])) ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
                <?php if (isset($formErrors['res_paket_id'])): ?>
                  <span class="field-error" role="alert"><?= e($formErrors['res_paket_id']) ?></span>
                <?php endif; ?>
              </div>

              <div class="field">
                <label for="admin_res_nama">Nama Pengunjung</label>
                <input
                  type="text"
                  id="admin_res_nama"
                  name="nama_pengunjung"
                  placeholder="Nama lengkap pengunjung"
                  value="<?= e((string) $reservasiForm['nama_pengunjung']) ?>"
                  required
                  <?= isset($formErrors['res_nama']) ? 'aria-invalid="true"' : '' ?>
                >
                <?php if (isset($formErrors['res_nama'])): ?>
                  <span class="field-error" role="alert"><?= e($formErrors['res_nama']) ?></span>
                <?php endif; ?>
              </div>

              <div class="form-grid form-grid-2">
                <div class="field">
                  <label for="admin_res_telepon">Nomor WhatsApp / HP</label>
                  <input
                    type="tel"
                    id="admin_res_telepon"
                    name="telepon"
                    placeholder="08xxxxxxxxxx"
                    value="<?= e((string) $reservasiForm['telepon']) ?>"
                    required
                    <?= isset($formErrors['res_telepon']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <?php if (isset($formErrors['res_telepon'])): ?>
                    <span class="field-error" role="alert"><?= e($formErrors['res_telepon']) ?></span>
                  <?php endif; ?>
                </div>

                <div class="field">
                  <label for="admin_res_email">Email</label>
                  <input
                    type="email"
                    id="admin_res_email"
                    name="email"
                    placeholder="nama@contoh.com"
                    value="<?= e((string) $reservasiForm['email']) ?>"
                    required
                    <?= isset($formErrors['res_email']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <?php if (isset($formErrors['res_email'])): ?>
                    <span class="field-error" role="alert"><?= e($formErrors['res_email']) ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="form-grid form-grid-2">
                <div class="field">
                  <label for="admin_res_tanggal">Tanggal Kunjungan</label>
                  <input
                    type="date"
                    id="admin_res_tanggal"
                    name="tanggal_kunjungan"
                    value="<?= e((string) $reservasiForm['tanggal_kunjungan']) ?>"
                    required
                    <?= isset($formErrors['res_tanggal']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <?php if (isset($formErrors['res_tanggal'])): ?>
                    <span class="field-error" role="alert"><?= e($formErrors['res_tanggal']) ?></span>
                  <?php endif; ?>
                </div>

                <div class="field">
                  <label for="admin_res_jumlah">Jumlah Pengunjung</label>
                  <input
                    type="number"
                    id="admin_res_jumlah"
                    name="jumlah_pengunjung"
                    min="1"
                    max="200"
                    value="<?= e((string) $reservasiForm['jumlah_pengunjung']) ?>"
                    required
                    <?= isset($formErrors['res_jumlah']) ? 'aria-invalid="true"' : '' ?>
                  >
                  <?php if (isset($formErrors['res_jumlah'])): ?>
                    <span class="field-error" role="alert"><?= e($formErrors['res_jumlah']) ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="field">
                <label for="admin_res_status">Status Reservasi</label>
                <select id="admin_res_status" name="status">
                  <option value="menunggu" <?= $reservasiForm['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                  <option value="dikonfirmasi" <?= $reservasiForm['status'] === 'dikonfirmasi' ? 'selected' : '' ?>>Dikonfirmasi</option>
                  <option value="selesai" <?= $reservasiForm['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                  <option value="dibatalkan" <?= $reservasiForm['status'] === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                </select>
              </div>

              <div class="field">
                <label for="admin_res_catatan">Catatan (Opsional)</label>
                <textarea
                  id="admin_res_catatan"
                  name="catatan"
                  rows="3"
                  placeholder="Catatan khusus kunjungan atau permintaan rombongan..."
                ><?= e((string) $reservasiForm['catatan']) ?></textarea>
              </div>

              <div style="display: flex; flex-wrap: wrap; gap: 0.65rem;">
                <button type="submit" class="btn btn-primary">
                  <?= $isEditingReservasi ? 'Simpan Perubahan' : 'Simpan Reservasi' ?>
                </button>
                <?php if ($isEditingReservasi): ?>
                  <a href="kelola.php?tab=reservasi" class="btn btn-outline">Batal Edit</a>
                <?php endif; ?>
              </div>
            </div>
          </form>
        </section>

        <section aria-labelledby="daftar-reservasi-heading" style="min-width: 0;">
          <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem; margin-bottom: 1rem;">
            <div>
              <h2 id="daftar-reservasi-heading" style="font-size: 1.35rem;">Data Reservasi (<?= count($reservasiList) ?>)</h2>
              <span class="field-hint">Total tersimpan di database: <?= $counts['reservasi_total'] ?> reservasi.</span>
            </div>
            <a href="index.php#reservasi" class="btn btn-outline btn-sm">Formulir Publik</a>
          </div>

          <form method="get" action="kelola.php" class="toolbar-inline">
            <input type="hidden" name="tab" value="reservasi">
            <div class="toolbar-filters">
              <label for="res-q" class="sr-only">Cari reservasi</label>
              <input type="search" id="res-q" name="q" placeholder="Cari kode booking, nama, atau email..." value="<?= e($searchQuery) ?>" style="flex: 1 1 200px;">
              <label for="res-st" class="sr-only">Filter status reservasi</label>
              <select id="res-st" name="status">
                <option value="">Semua status</option>
                <option value="menunggu" <?= $filterStatus === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                <option value="dikonfirmasi" <?= $filterStatus === 'dikonfirmasi' ? 'selected' : '' ?>>Dikonfirmasi</option>
                <option value="selesai" <?= $filterStatus === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                <option value="dibatalkan" <?= $filterStatus === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
              </select>
              <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
              <?php if ($searchQuery !== '' || $filterStatus !== ''): ?>
                <a href="kelola.php?tab=reservasi" class="btn btn-outline btn-sm">Reset</a>
              <?php endif; ?>
            </div>
          </form>

          <?php if (empty($reservasiList)): ?>
            <div class="state-box">
              <h3><?= ($searchQuery !== '' || $filterStatus !== '') ? 'Tidak ada reservasi yang sesuai filter' : 'Belum ada data reservasi tersimpan' ?></h3>
              <p>
                <?= ($searchQuery !== '' || $filterStatus !== '')
                  ? 'Ubah kata kunci pencarian atau reset filter status.'
                  : 'Catat reservasi melalui formulir di samping atau buat dari halaman utama.' ?>
              </p>
              <a href="<?= ($searchQuery !== '' || $filterStatus !== '') ? 'kelola.php?tab=reservasi' : 'index.php#reservasi' ?>" class="btn btn-outline btn-sm">
                <?= ($searchQuery !== '' || $filterStatus !== '') ? 'Reset Filter' : 'Buka Formulir Reservasi' ?>
              </a>
            </div>
          <?php else: ?>
            <div class="data-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th scope="col">Kode &amp; Pengunjung</th>
                    <th scope="col">Paket &amp; Tanggal</th>
                    <th scope="col">Estimasi &amp; Status</th>
                    <th scope="col">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($reservasiList as $res): ?>
                    <?php $meta = reservation_status_meta((string) $res['status']); ?>
                    <tr>
                      <td data-label="Pengunjung">
                        <div>
                          <strong class="tabular" style="display: block; color: var(--teal-text);"><?= e($res['kode_booking']) ?></strong>
                          <span><?= e($res['nama_pengunjung']) ?></span>
                          <div style="font-size: 0.82rem; color: var(--muted);"><?= e($res['email']) ?></div>
                          <div style="font-size: 0.82rem; color: var(--muted);"><?= e($res['telepon']) ?></div>
                          <?php if ($res['catatan'] !== ''): ?>
                            <div style="font-size: 0.82rem; color: var(--muted); margin-top: 0.25rem;">Catatan: <?= e($res['catatan']) ?></div>
                          <?php endif; ?>
                        </div>
                      </td>
                      <td data-label="Paket & Tanggal">
                        <div>
                          <strong style="display: block;"><?= e($res['nama_paket_snapshot']) ?></strong>
                          <span class="tabular" style="font-size: 0.85rem; color: var(--muted);">
                            <?= e($res['tanggal_kunjungan']) ?> (<?= $res['tipe_hari'] === 'weekend' ? 'Akhir Pekan' : 'Hari Kerja' ?>) · <?= (int) $res['jumlah_pengunjung'] ?> org
                          </span>
                        </div>
                      </td>
                      <td data-label="Estimasi & Status" class="tabular">
                        <strong style="display: block;"><?= e(format_rupiah((int) $res['total_harga'])) ?></strong>
                        <div style="margin-top: 0.35rem;">
                          <span class="badge <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span>
                        </div>
                      </td>
                      <td data-label="Aksi">
                        <div class="row-actions" style="flex-direction: column; align-items: flex-end; gap: 0.45rem;">
                          <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                            <a href="kelola.php?tab=reservasi&edit=<?= (int) $res['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                            <button
                              type="button"
                              class="btn btn-danger btn-sm"
                              data-delete-trigger
                              data-item-id="<?= (int) $res['id'] ?>"
                              data-item-name="<?= e($res['kode_booking'] . ' (' . $res['nama_pengunjung'] . ')') ?>"
                              data-item-action="delete_reservasi"
                            >
                              Hapus
                            </button>
                          </div>
                          <form method="post" action="kelola.php?tab=reservasi" class="inline-status-form">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="action" value="update_reservasi_status">
                            <input type="hidden" name="id" value="<?= (int) $res['id'] ?>">
                            <label for="status-res-<?= (int) $res['id'] ?>" class="sr-only">Ubah status reservasi <?= e($res['kode_booking']) ?></label>
                            <select id="status-res-<?= (int) $res['id'] ?>" name="status">
                              <option value="menunggu" <?= $res['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                              <option value="dikonfirmasi" <?= $res['status'] === 'dikonfirmasi' ? 'selected' : '' ?>>Dikonfirmasi</option>
                              <option value="selesai" <?= $res['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                              <option value="dibatalkan" <?= $res['status'] === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                            </select>
                            <button type="submit" class="btn btn-outline btn-sm">Simpan</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>
    <?php endif; ?>
  </main>

  <dialog id="delete-dialog" class="modal-dialog" aria-labelledby="delete-dialog-title">
    <div class="modal-inner">
      <h2 id="delete-dialog-title" style="font-size: 1.35rem;">Konfirmasi penghapusan data</h2>
      <p style="margin: 0.65rem 0 0; color: var(--muted);">
        Anda akan menghapus <strong id="delete-item-name" style="color: var(--ink);">data ini</strong> secara permanen dari database MySQL. Tindakan ini tidak dapat dibatalkan.
      </p>
      <form method="post" action="kelola.php?tab=<?= e($activeTab) ?>" class="modal-actions">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" id="delete-item-action" value="">
        <input type="hidden" name="id" id="delete-item-id" value="">
        <button type="button" id="delete-cancel-btn" class="btn btn-outline btn-sm">Batal</button>
        <button type="submit" class="btn btn-danger btn-sm">Ya, Hapus Permanen</button>
      </form>
    </div>
  </dialog>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <div class="footer-brand">Ocean Dream Samudra Ancol</div>
          <p class="footer-note">Panel pengelolaan data berbasis PHP 8 dan MySQL (PDO Prepared Statements) untuk XAMPP.</p>
        </div>
        <ul class="footer-links">
          <li><a href="index.php">Website Publik</a></li>
          <li><a href="kelola.php?tab=paket">CRUD Paket</a></li>
          <li><a href="kelola.php?tab=jadwal">CRUD Jadwal</a></li>
          <li><a href="kelola.php?tab=reservasi">Reservasi</a></li>
          <li><a href="setup.php">Inisialisasi DB</a></li>
        </ul>
      </div>
      <div class="footer-bottom">
        <span>Dikembangkan oleh Adit Putra Arfiana (NPM 2514101072), Universitas Majalengka.</span>
        <span>Database: <?= e(DB_NAME) ?></span>
      </div>
    </div>
  </footer>
</body>
</html>
