<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

$page_title = 'Ubah Data Calon Siswa | SMK Coding';
$active_nav = 'index';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$flash = get_flash();
$errors = $_SESSION['edit_errors'] ?? [];
$old = $_SESSION['edit_old'] ?? null;
unset($_SESSION['edit_errors'], $_SESSION['edit_old']);

$siswa = null;
$load_error = null;

if ($db === null) {
    $load_error = 'Koneksi database MySQL belum aktif (' . (string) $db_error . ').';
} elseif (!$id) {
    $load_error = 'Parameter ID calon siswa tidak valid.';
} else {
    try {
        $stmt = mysqli_prepare(
            $db,
            'SELECT id, nama, alamat, jenis_kelamin, agama, sekolah_asal FROM calon_siswa WHERE id = ?'
        );
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $siswa = mysqli_fetch_assoc($res) ?: null;
        mysqli_stmt_close($stmt);

        if ($siswa === null) {
            $load_error = 'Data calon siswa dengan ID #' . $id . ' tidak ditemukan di database.';
        }
    } catch (mysqli_sql_exception $exception) {
        $load_error = $exception->getMessage();
    }
}

$nama = (string) ($old['nama'] ?? ($siswa['nama'] ?? ''));
$alamat = (string) ($old['alamat'] ?? ($siswa['alamat'] ?? ''));
$jk = (string) ($old['jenis_kelamin'] ?? ($siswa['jenis_kelamin'] ?? ''));
$agama = (string) ($old['agama'] ?? ($siswa['agama'] ?? ''));
$sekolah = (string) ($old['sekolah_asal'] ?? ($siswa['sekolah_asal'] ?? ''));

require __DIR__ . '/includes/header.php';
?>

<nav class="breadcrumb" aria-label="Jejak navigasi">
  <a href="index.php">Daftar Pendaftar</a> / Ubah Data
</nav>

<section class="page-intro">
  <span class="section-index">Pembaruan data</span>
  <h1>Ubah Data Calon Siswa<?= $siswa !== null ? ' #' . (int) $siswa['id'] : '' ?></h1>
  <p class="page-lead">
    Perbarui informasi pendaftar di bawah ini. Perubahan disimpan ke tabel <code>calon_siswa</code> menggunakan Prepared Statement.
  </p>
</section>

<?php if ($flash !== null): ?>
  <div class="alert alert-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
    <div class="alert-body">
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

<?php if ($load_error !== null || $siswa === null): ?>
  <section class="state-panel" role="alert" aria-labelledby="edit-error-heading">
    <h2 id="edit-error-heading">Data tidak dapat dimuat</h2>
    <p><?= e((string) $load_error) ?></p>
    <a href="index.php" class="btn btn-primary">Kembali ke Daftar Pendaftar</a>
  </section>
<?php else: ?>
  <div class="form-layout">
    <section class="sheet" aria-labelledby="edit-form-heading">
      <div id="form-error-summary" class="alert alert-error" role="alert"<?= empty($errors) ? ' hidden' : '' ?>>
        <div class="alert-body">
          <div>
            <p class="alert-title">Periksa kembali isian formulir</p>
            <p class="alert-text" data-summary-text>
              <?= !empty($errors) ? 'Terdapat ' . count($errors) . ' isian yang perlu diperbaiki.' : '' ?>
            </p>
          </div>
        </div>
      </div>

      <form action="proses-edit.php" method="POST" novalidate data-validate-form>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int) $siswa['id'] ?>">

        <fieldset class="form-fieldset">
          <legend id="edit-form-heading">Edit Identitas Pendaftar</legend>

          <div class="field">
            <div class="field-label-row">
              <label for="nama" class="field-label">Nama Lengkap <span class="required-mark" aria-hidden="true">*</span></label>
              <span id="count-nama" class="char-counter" aria-live="off">0/64</span>
            </div>
            <input
              type="text"
              id="nama"
              name="nama"
              class="form-input"
              value="<?= e($nama) ?>"
              maxlength="64"
              required
              data-counter-target="count-nama"
              aria-describedby="error-nama"
              <?= isset($errors['nama']) ? 'aria-invalid="true"' : '' ?>
            >
            <p id="error-nama" class="field-error" role="alert"><?= isset($errors['nama']) ? e($errors['nama']) : '' ?></p>
          </div>

          <div class="field">
            <div class="field-label-row">
              <label for="alamat" class="field-label">Alamat Lengkap <span class="required-mark" aria-hidden="true">*</span></label>
              <span id="count-alamat" class="char-counter" aria-live="off">0/255</span>
            </div>
            <textarea
              id="alamat"
              name="alamat"
              class="form-textarea"
              maxlength="255"
              required
              data-counter-target="count-alamat"
              aria-describedby="error-alamat"
              <?= isset($errors['alamat']) ? 'aria-invalid="true"' : '' ?>
            ><?= e($alamat) ?></textarea>
            <p id="error-alamat" class="field-error" role="alert"><?= isset($errors['alamat']) ? e($errors['alamat']) : '' ?></p>
          </div>

          <fieldset class="radio-fieldset" aria-describedby="error-jenis_kelamin">
            <legend>Jenis Kelamin <span class="required-mark" aria-hidden="true">*</span></legend>
            <div class="radio-grid">
              <label class="radio-option">
                <input type="radio" name="jenis_kelamin" value="laki-laki" required<?= $jk === 'laki-laki' ? ' checked' : '' ?>>
                <span>Laki-laki</span>
              </label>
              <label class="radio-option">
                <input type="radio" name="jenis_kelamin" value="perempuan" required<?= $jk === 'perempuan' ? ' checked' : '' ?>>
                <span>Perempuan</span>
              </label>
            </div>
            <p id="error-jenis_kelamin" class="field-error" role="alert"><?= isset($errors['jenis_kelamin']) ? e($errors['jenis_kelamin']) : '' ?></p>
          </fieldset>

          <div class="field">
            <label for="agama" class="field-label">Agama <span class="required-mark" aria-hidden="true">*</span></label>
            <select id="agama" name="agama" class="form-select" required aria-describedby="error-agama">
              <option value="">Pilih agama</option>
              <?php foreach (allowed_agama() as $opsi): ?>
                <option value="<?= e($opsi) ?>"<?= $agama === $opsi ? ' selected' : '' ?>><?= e($opsi) ?></option>
              <?php endforeach; ?>
            </select>
            <p id="error-agama" class="field-error" role="alert"><?= isset($errors['agama']) ? e($errors['agama']) : '' ?></p>
          </div>

          <div class="field">
            <div class="field-label-row">
              <label for="sekolah_asal" class="field-label">Sekolah Asal <span class="required-mark" aria-hidden="true">*</span></label>
              <span id="count-sekolah" class="char-counter" aria-live="off">0/64</span>
            </div>
            <input
              type="text"
              id="sekolah_asal"
              name="sekolah_asal"
              class="form-input"
              value="<?= e($sekolah) ?>"
              maxlength="64"
              required
              data-counter-target="count-sekolah"
              aria-describedby="error-sekolah_asal"
              <?= isset($errors['sekolah_asal']) ? 'aria-invalid="true"' : '' ?>
            >
            <p id="error-sekolah_asal" class="field-error" role="alert"><?= isset($errors['sekolah_asal']) ? e($errors['sekolah_asal']) : '' ?></p>
          </div>

          <div class="form-actions">
            <button type="submit" name="simpan" value="Simpan" class="btn btn-primary">Simpan Perubahan</button>
            <a href="index.php" class="btn btn-secondary">Batal</a>
          </div>
        </fieldset>
      </form>
    </section>

    <aside class="form-aside" aria-labelledby="record-meta-heading">
      <span class="section-index">Informasi baris data</span>
      <h2 id="record-meta-heading">Detail Rekaman</h2>
      <ul class="rule-list">
        <li>
          <strong>Nomor ID Database</strong>
          #<?= (int) $siswa['id'] ?> (kunci utama auto-increment, tidak dapat diubah).
        </li>
        <li>
          <strong>Keamanan Pembaruan</strong>
          Perubahan dilindungi token CSRF per sesi dan dieksekusi dengan query berparameter.
        </li>
      </ul>
    </aside>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
