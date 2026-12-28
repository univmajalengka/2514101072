<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

$page_title = 'Formulir Pendaftaran Siswa Baru | SMK Coding';
$active_nav = 'form';

$flash = get_flash();
$errors = $_SESSION['form_errors'] ?? [];
$old = $_SESSION['form_old'] ?? [];
unset($_SESSION['form_errors'], $_SESSION['form_old']);

$nama = (string) ($old['nama'] ?? '');
$alamat = (string) ($old['alamat'] ?? '');
$jk = (string) ($old['jenis_kelamin'] ?? '');
$agama = (string) ($old['agama'] ?? '');
$sekolah = (string) ($old['sekolah_asal'] ?? '');

require __DIR__ . '/includes/header.php';
?>

<section class="page-intro">
  <span class="section-index">01 / Pendaftaran baru</span>
  <h1>Formulir Pendaftaran Siswa Baru</h1>
  <p class="page-lead">
    Lengkapi identitas calon siswa di bawah ini sesuai dokumen ijazah atau kartu keluarga. Seluruh kolom wajib diisi sebelum data dikirim ke database pendaftaran SMK Coding.
  </p>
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

<?php if ($db === null): ?>
  <div class="alert alert-warn" role="alert">
    <div class="alert-body">
      <svg class="alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M12 3L2 20h20L12 3z"></path>
        <path d="M12 9v5M12 17h.01"></path>
      </svg>
      <div>
        <p class="alert-title">Koneksi database belum aktif</p>
        <p class="alert-text">
          Layanan MySQL belum dapat dijangkau (<?= e((string) $db_error) ?>). Pastikan MySQL berjalan, file <code>calon_siswa.sql</code> sudah diimpor, dan pengaturan di <code>koneksi.php</code> sesuai.
        </p>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="form-layout">
  <section class="sheet" aria-labelledby="form-heading">
    <div id="form-error-summary" class="alert alert-error" role="alert"<?= empty($errors) ? ' hidden' : '' ?>>
      <div class="alert-body">
        <svg class="alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="12" cy="12" r="9"></circle>
          <path d="M12 8v5M12 16h.01"></path>
        </svg>
        <div>
          <p class="alert-title">Periksa kembali isian formulir</p>
          <p class="alert-text" data-summary-text>
            <?= !empty($errors) ? 'Terdapat ' . count($errors) . ' isian yang perlu diperbaiki sebelum data dikirim.' : '' ?>
          </p>
        </div>
      </div>
    </div>

    <form action="proses-pendaftaran-2.php" method="POST" novalidate data-validate-form>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <fieldset class="form-fieldset">
        <legend id="form-heading">Data Identitas Calon Siswa</legend>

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
            autocomplete="name"
            placeholder="Masukkan nama lengkap sesuai ijazah"
            required
            data-counter-target="count-nama"
            aria-describedby="hint-nama error-nama"
            <?= isset($errors['nama']) ? 'aria-invalid="true"' : '' ?>
          >
          <p id="hint-nama" class="field-hint">Maksimal 64 karakter sesuai struktur kolom database.</p>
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
            autocomplete="street-address"
            placeholder="Masukkan jalan, nomor rumah, RT/RW, kelurahan, kecamatan, dan kota"
            required
            data-counter-target="count-alamat"
            aria-describedby="hint-alamat error-alamat"
            <?= isset($errors['alamat']) ? 'aria-invalid="true"' : '' ?>
          ><?= e($alamat) ?></textarea>
          <p id="hint-alamat" class="field-hint">Maksimal 255 karakter.</p>
          <p id="error-alamat" class="field-error" role="alert"><?= isset($errors['alamat']) ? e($errors['alamat']) : '' ?></p>
        </div>

        <fieldset class="radio-fieldset" aria-describedby="error-jenis_kelamin">
          <legend>Jenis Kelamin <span class="required-mark" aria-hidden="true">*</span></legend>
          <div class="radio-grid">
            <label class="radio-option">
              <input
                type="radio"
                name="jenis_kelamin"
                value="laki-laki"
                required
                <?= $jk === 'laki-laki' ? 'checked' : '' ?>
                <?= isset($errors['jenis_kelamin']) ? 'aria-invalid="true"' : '' ?>
              >
              <span>Laki-laki</span>
            </label>
            <label class="radio-option">
              <input
                type="radio"
                name="jenis_kelamin"
                value="perempuan"
                required
                <?= $jk === 'perempuan' ? 'checked' : '' ?>
                <?= isset($errors['jenis_kelamin']) ? 'aria-invalid="true"' : '' ?>
              >
              <span>Perempuan</span>
            </label>
          </div>
          <p id="error-jenis_kelamin" class="field-error" role="alert"><?= isset($errors['jenis_kelamin']) ? e($errors['jenis_kelamin']) : '' ?></p>
        </fieldset>

        <div class="field">
          <label for="agama" class="field-label">Agama <span class="required-mark" aria-hidden="true">*</span></label>
          <select
            id="agama"
            name="agama"
            class="form-select"
            required
            aria-describedby="error-agama"
            <?= isset($errors['agama']) ? 'aria-invalid="true"' : '' ?>
          >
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
            placeholder="Masukkan nama SMP atau MTs asal"
            required
            data-counter-target="count-sekolah"
            aria-describedby="hint-sekolah error-sekolah_asal"
            <?= isset($errors['sekolah_asal']) ? 'aria-invalid="true"' : '' ?>
          >
          <p id="hint-sekolah" class="field-hint">Tulis nama resmi sekolah asal, maksimal 64 karakter.</p>
          <p id="error-sekolah_asal" class="field-error" role="alert"><?= isset($errors['sekolah_asal']) ? e($errors['sekolah_asal']) : '' ?></p>
        </div>

        <div class="form-actions">
          <button type="submit" name="daftar" value="Daftar" class="btn btn-primary">Kirim Pendaftaran</button>
          <a href="index.php" class="btn btn-secondary">Lihat Daftar Pendaftar</a>
        </div>
      </fieldset>
    </form>
  </section>

  <aside class="form-aside" aria-labelledby="aside-guide-heading">
    <span class="section-index">Ketentuan pengisian</span>
    <h2 id="aside-guide-heading">Standar Data &amp; Validasi</h2>
    <p class="finding-explanation">
      Formulir ini terhubung langsung ke tabel <code>calon_siswa</code> pada database <code>pendaftaran_siswa</code> melalui skrip <code>proses-pendaftaran-2.php</code>.
    </p>
    <ul class="rule-list">
      <li>
        <strong>Batas panjang kolom SQL</strong>
        Nama dan sekolah asal dibatasi 64 karakter, sedangkan alamat 255 karakter agar tidak terpotong oleh skema MySQL.
      </li>
      <li>
        <strong>Penyimpanan aman (Prepared Statement)</strong>
        Karakter khusus seperti tanda kutip pada nama atau alamat ditangani secara aman tanpa memicu error sintaks SQL.
      </li>
      <li>
        <strong>Validasi ganda (klien dan server)</strong>
        Setiap isian diperiksa sebelum dikirim dan diverifikasi ulang oleh PHP sebelum disimpan.
      </li>
      <li>
        <strong>Dokumentasi perbaikan error</strong>
        Lihat daftar lengkap 10 temuan error dari kode tugas awal beserta solusinya di halaman <a href="analisis-error.php">Analisis Error</a>.
      </li>
    </ul>
  </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
