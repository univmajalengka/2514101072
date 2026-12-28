<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

$page_title = 'Daftar Pendaftar Siswa Baru | SMK Coding';
$active_nav = 'index';

$flash = get_flash();
$status = isset($_GET['status']) ? (string) $_GET['status'] : '';

if ($flash === null && $status !== '') {
    if ($status === 'sukses') {
        $flash = [
            'type' => 'success',
            'title' => 'Pendaftaran berhasil disimpan',
            'message' => 'Data calon siswa baru telah tercatat ke dalam tabel calon_siswa.',
        ];
    } elseif ($status === 'diperbarui') {
        $flash = [
            'type' => 'success',
            'title' => 'Data diperbarui',
            'message' => 'Perubahan data calon siswa telah tersimpan.',
        ];
    } elseif ($status === 'dihapus') {
        $flash = [
            'type' => 'success',
            'title' => 'Data dihapus',
            'message' => 'Satu baris data calon siswa telah dihapus dari database.',
        ];
    } elseif ($status === 'gagal') {
        $flash = [
            'type' => 'error',
            'title' => 'Proses gagal dijalankan',
            'message' => 'Permintaan ke database tidak berhasil. Periksa koneksi MySQL dan struktur tabel calon_siswa.',
        ];
    }
}

$rows = [];
$query_error = null;

if ($db !== null) {
    try {
        $result = mysqli_query(
            $db,
            'SELECT id, nama, alamat, jenis_kelamin, agama, sekolah_asal FROM calon_siswa ORDER BY id DESC'
        );
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        mysqli_free_result($result);
    } catch (mysqli_sql_exception $exception) {
        $query_error = $exception->getMessage();
    }
}

$total_rows = count($rows);

require __DIR__ . '/includes/header.php';
?>

<section class="page-intro">
  <span class="section-index">01 / Buku induk pendaftaran</span>
  <div class="page-intro-row">
    <div>
      <h1>Daftar Calon Siswa SMK Coding</h1>
      <p class="page-lead">
        Kelola data calon siswa yang masuk dari formulir pendaftaran. Gunakan pencarian dan penyaring di bawah untuk menemukan pendaftar berdasarkan nama, sekolah asal, jenis kelamin, atau agama.
      </p>
    </div>
    <div class="btn-group">
      <a href="form-daftar.php" class="btn btn-primary">Tambah Pendaftar Baru</a>
      <a href="analisis-error.php" class="btn btn-secondary">Lihat Analisis Error</a>
    </div>
  </div>
</section>

<?php if ($flash !== null): ?>
  <div class="alert alert-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
    <div class="alert-body">
      <svg class="alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <?php if ($flash['type'] === 'error'): ?>
          <circle cx="12" cy="12" r="9"></circle>
          <path d="M12 8v5M12 16h.01"></path>
        <?php else: ?>
          <circle cx="12" cy="12" r="9"></circle>
          <path d="M8.5 12.5l2.5 2.5 4.5-5"></path>
        <?php endif; ?>
      </svg>
      <div>
        <p class="alert-title"><?= e($flash['title']) ?></p>
        <p class="alert-text"><?= e($flash['message']) ?></p>
      </div>
    </div>
    <button type="button" class="alert-dismiss" data-dismiss-alert aria-label="Tutup pemberitahuan">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M6 6l12 12M18 6l-12 12"></path>
      </svg>
    </button>
  </div>
<?php endif; ?>

<?php if ($db === null || $query_error !== null): ?>
  <section class="state-panel" role="alert" aria-labelledby="db-error-title">
    <span class="section-index">Status koneksi database</span>
    <h2 id="db-error-title">Database pendaftaran_siswa belum siap digunakan</h2>
    <p>
      Aplikasi tidak dapat membaca tabel <code>calon_siswa</code> karena sistem menerima pesan:
      <code><?= e((string) ($db_error ?? $query_error)) ?></code>
    </p>
    <ol class="state-steps">
      <li>Nyalakan layanan Apache dan MySQL di panel kontrol XAMPP atau Laragon.</li>
      <li>Buka phpMyAdmin lalu impor file <code>calon_siswa.sql</code> untuk membuat database dan tabel secara otomatis.</li>
      <li>Jika akun MySQL Anda memakai password, sesuaikan variabel <code>$password</code> di file <code>koneksi.php</code>.</li>
    </ol>
    <div class="btn-group">
      <a href="index.php" class="btn btn-primary">Muat Ulang Halaman</a>
      <a href="analisis-error.php" class="btn btn-secondary">Baca Penjelasan Error</a>
    </div>
  </section>
<?php elseif ($total_rows === 0): ?>
  <section class="state-panel" aria-labelledby="empty-title">
    <span class="section-index">0 pendaftar tercatat</span>
    <h2 id="empty-title">Belum ada data calon siswa</h2>
    <p>
      Koneksi ke database <code>pendaftaran_siswa</code> sudah aktif, tetapi tabel <code>calon_siswa</code> masih kosong. Mulai dengan mengisi satu data melalui formulir pendaftaran.
    </p>
    <div class="btn-group">
      <a href="form-daftar.php" class="btn btn-primary">Isi Formulir Pendaftaran</a>
    </div>
  </section>
<?php else: ?>
  <div class="summary-strip">
    <div class="summary-metric">
      <span class="summary-number"><?= $total_rows ?></span>
      <span class="summary-label">calon siswa tersimpan di database</span>
    </div>
    <p id="filter-status" class="filter-status" aria-live="polite">
      Menampilkan <?= $total_rows ?> dari <?= $total_rows ?> data calon siswa.
    </p>
  </div>

  <section class="filter-bar" aria-label="Pencarian dan penyaring data pendaftar">
    <div class="filter-field filter-field-search">
      <label for="filter-search">Cari nama, sekolah asal, atau alamat</label>
      <input
        type="search"
        id="filter-search"
        class="form-input"
        placeholder="Ketik kata kunci pencarian"
      >
    </div>

    <div class="filter-field">
      <label for="filter-gender">Jenis Kelamin</label>
      <select id="filter-gender" class="form-select">
        <option value="">Semua</option>
        <option value="laki-laki">Laki-laki</option>
        <option value="perempuan">Perempuan</option>
      </select>
    </div>

    <div class="filter-field">
      <label for="filter-agama">Agama</label>
      <select id="filter-agama" class="form-select">
        <option value="">Semua</option>
        <?php foreach (allowed_agama() as $opsi): ?>
          <option value="<?= e($opsi) ?>"><?= e($opsi) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="filter-field">
      <button type="button" id="filter-reset" class="btn btn-secondary">Reset Filter</button>
    </div>
  </section>

  <section id="empty-filter-state" class="state-panel" hidden aria-labelledby="empty-filter-heading">
    <h2 id="empty-filter-heading">Tidak ada data yang cocok dengan filter</h2>
    <p>Ubah kata kunci pencarian atau kembalikan pilihan filter untuk melihat seluruh data calon siswa.</p>
    <button type="button" class="btn btn-secondary" data-reset-filters>Tampilkan Semua Data</button>
  </section>

  <div id="ledger-wrap" class="ledger-wrap">
    <table class="ledger-table">
      <caption class="sr-only">Daftar calon siswa baru SMK Coding</caption>
      <thead>
        <tr>
          <th scope="col">ID</th>
          <th scope="col">Nama Lengkap</th>
          <th scope="col">Jenis Kelamin</th>
          <th scope="col">Agama</th>
          <th scope="col">Sekolah Asal</th>
          <th scope="col">Alamat</th>
          <th scope="col">Aksi</th>
        </tr>
      </thead>
      <tbody id="siswa-tbody">
        <?php foreach ($rows as $siswa): ?>
          <?php
            $search_blob = strtolower(
                $siswa['nama'] . ' ' . $siswa['sekolah_asal'] . ' ' . $siswa['alamat'] . ' ' . $siswa['agama']
            );
          ?>
          <tr
            data-row
            data-search="<?= e($search_blob) ?>"
            data-gender="<?= e((string) $siswa['jenis_kelamin']) ?>"
            data-agama="<?= e((string) $siswa['agama']) ?>"
          >
            <td data-label="ID" class="cell-id">#<?= (int) $siswa['id'] ?></td>
            <td data-label="Nama Lengkap" class="cell-name"><?= e((string) $siswa['nama']) ?></td>
            <td data-label="Jenis Kelamin"><?= e(format_jenis_kelamin((string) $siswa['jenis_kelamin'])) ?></td>
            <td data-label="Agama"><?= e((string) $siswa['agama']) ?></td>
            <td data-label="Sekolah Asal"><?= e((string) $siswa['sekolah_asal']) ?></td>
            <td data-label="Alamat"><?= e((string) $siswa['alamat']) ?></td>
            <td data-label="Aksi">
              <div class="row-actions">
                <a href="edit-siswa.php?id=<?= (int) $siswa['id'] ?>" class="btn btn-secondary btn-sm">Ubah</a>
                <button
                  type="button"
                  class="btn btn-danger btn-sm"
                  data-delete-trigger
                  data-id="<?= (int) $siswa['id'] ?>"
                  data-nama="<?= e((string) $siswa['nama']) ?>"
                >Hapus</button>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <dialog id="delete-dialog" class="confirm-dialog" aria-labelledby="delete-dialog-title">
    <h2 id="delete-dialog-title">Hapus data calon siswa?</h2>
    <p>
      Anda akan menghapus data atas nama <strong id="delete-student-name"></strong> dari tabel <code>calon_siswa</code>. Tindakan ini tidak dapat dibatalkan.
    </p>
    <form action="hapus-siswa.php" method="POST" class="dialog-actions">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="id" id="delete-student-id" value="">
      <button type="button" id="delete-cancel" class="btn btn-secondary">Batal</button>
      <button type="submit" class="btn btn-danger">Ya, Hapus Data</button>
    </form>
  </dialog>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
