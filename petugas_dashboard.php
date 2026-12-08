<?php
/**
 * petugas_dashboard.php - Halaman Petugas
 * - Hanya menampilkan aduan yang ditugaskan kepada petugas yang login.
 * - Perubahan status divalidasi di backend (ubah_status_aduan):
 *     Diajukan -> Diproses / Ditolak (Ditolak wajib alasan)
 *     Diproses -> Selesai (wajib catatan)
 * Semua query ada di backend.php.
 */
require_once __DIR__ . '/backend.php';
require_once __DIR__ . '/tampilan.php';

require_login('petugas');

$idPetugas = (int) $_SESSION['id_pengguna'];

/* ---------- Proses pembaruan status ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'update_status') {
    if (!csrf_valid()) {
        set_flash('danger', 'Sesi tidak valid. Silakan ulangi.');
        redirect('petugas_dashboard.php');
    }

    $hasil = ubah_status_aduan(
        $idPetugas,
        (int) ($_POST['id_pengaduan'] ?? 0),
        $_POST['status_baru'] ?? '',
        $_POST['catatan'] ?? ''
    );

    set_flash($hasil['ok'] ? 'success' : 'danger', $hasil['pesan']);
    redirect('petugas_dashboard.php');
}

/* ---------- Filter & daftar tugas ---------- */
$status = in_array($_GET['status'] ?? '', STATUS_LIST, true) ? $_GET['status'] : '';

$filter = [
    'cari'     => trim($_GET['cari'] ?? ''),
    'kategori' => (int) ($_GET['kategori'] ?? 0),
    'wilayah'  => (int) ($_GET['wilayah'] ?? 0),
    'dari' => valid_tanggal($_GET['dari'] ?? '') ? $_GET['dari'] : '',
    'sampai' => valid_tanggal($_GET['sampai'] ?? '') ? $_GET['sampai'] : '',
    'status'   => $status,
];

$daftarAduan = cari_aduan(['pg.id_petugas = ?'], [$idPetugas], $filter);
$kategoriList = ambil_semua_kategori();
$wilayahList = ambil_master('wilayah');

$judulHalaman = 'Halaman Petugas';
$tanpaNavbar = true;
$bodyClass = 'dashboard-layout';
require __DIR__ . '/header.php';
?>
<div class="dashboard-shell">
  <aside class="dashboard-sidebar">
    <div class="sidebar-topbar">
      <a class="sidebar-brand" href="petugas_dashboard.php" aria-label="Beranda Petugas">
        <img src="Images/Logo-PDAM-Tirta-Musi.png" alt="Logo Tirta Musi">
        <span>Petugas Tirta Musi</span>
      </a>
      <button class="sidebar-toggle btn" type="button" data-bs-toggle="collapse" data-bs-target="#petugasSidebarNav" aria-expanded="false" aria-controls="petugasSidebarNav" aria-label="Buka menu navigasi">
        <i class="bi bi-three-dots-vertical" aria-hidden="true"></i>
      </button>
    </div>
    <nav id="petugasSidebarNav" class="sidebar-nav collapse" aria-label="Navigasi Petugas">
      <a class="sidebar-link active" href="petugas_dashboard.php"><i class="bi bi-inbox-fill" aria-hidden="true"></i> Daftar Aduan</a>
      <a class="sidebar-link" href="petugas_profil.php"><i class="bi bi-person-circle" aria-hidden="true"></i> Profil</a>
      <a class="sidebar-link" href="#logoutConfirmation" data-bs-toggle="modal" data-bs-target="#logoutConfirmation" aria-controls="logoutConfirmation"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar</a>
    </nav>
  </aside>
  <div class="dashboard-content">
    <header class="dashboard-page-header">
      <h1 class="h2 mb-1">Tim <?= e($_SESSION['nama_simulasi'] ?? 'Petugas') ?></h1>
      <p class="mb-0">Kelola dan perbarui status aduan yang ditugaskan kepada Anda.</p>
    </header>
<main class="dashboard-main">
  <div class="main-card">

    <?php tampilkan_flash(); ?>

    <!-- Filter tugas -->
    <form method="get" action="petugas_dashboard.php" class="filter-grid mb-4">
      <div class="filter-span-2">
        <label for="cari" class="form-label small">Cari Nomor Aduan</label>
        <input type="text" class="form-control" id="cari" name="cari" value="<?= e($filter['cari']) ?>"
               placeholder="Contoh: ADU-20261128-003">
      </div>
      <div>
        <label for="kategori" class="form-label small">Kategori</label>
        <select class="form-select" id="kategori" name="kategori" aria-label="Kategori">
          <option value="0">Kategori</option>
          <?php foreach ($kategoriList as $k): ?>
            <option value="<?= (int) $k['id_kategori'] ?>" <?= $filter['kategori'] === (int) $k['id_kategori'] ? 'selected' : '' ?>>
              <?= e($k['nama']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="wilayah" class="form-label small">Wilayah</label>
        <select class="form-select" id="wilayah" name="wilayah">
          <option value="0">Semua Wilayah</option>
          <?php foreach ($wilayahList as $wilayah): ?>
            <option value="<?= (int) $wilayah['id'] ?>" <?= $filter['wilayah'] === (int) $wilayah['id'] ? 'selected' : '' ?>>
              <?= e($wilayah['nama']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="status" class="form-label small">Status</label>
        <select class="form-select" id="status" name="status" aria-label="Status">
          <option value="">Status</option>
          <?php foreach (STATUS_LIST as $s): ?>
            <option value="<?= e($s) ?>" <?= $filter['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="dari" class="form-label small">Dari Tanggal</label>
        <input type="date" class="form-control" id="dari" name="dari" value="<?= e($filter['dari']) ?>" aria-label="Dari tanggal">
      </div>
      <div>
        <label for="sampai" class="form-label small">Sampai Tanggal</label>
        <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($filter['sampai']) ?>" aria-label="Sampai tanggal">
      </div>
      <div class="filter-actions">
        <button type="submit" class="btn btn-tirta flex-fill">Terapkan</button>
        <a href="petugas_dashboard.php" class="btn btn-outline-secondary flex-fill">Reset</a>
      </div>
    </form>

    <!-- Daftar aduan tugas -->
    <?php foreach ($daftarAduan as $a):
      $tindakLanjut = ambil_tindak_lanjut((int) $a['id_pengaduan']);
      $bisaUpdate = isset(TRANSISI_STATUS[$a['status']]);
      $collapseId = 'tugas-detail-' . (int) $a['id_pengaduan'];
    ?>
      <div class="aduan-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 aduan-toggle"
             role="button"
             tabindex="0"
             data-bs-toggle="collapse"
             data-bs-target="#<?= $collapseId ?>"
             aria-expanded="false"
             aria-controls="<?= $collapseId ?>">
          <div class="d-flex flex-wrap align-items-center gap-3">
            <h6 class="fw-bold mb-0">Nomor Aduan: <?= e($a['nomor_aduan']) ?></h6>
            <span class="badge rounded-pill status-badge <?= badge_class($a['status']) ?>"><?= e($a['status']) ?></span>
          </div>
          <span class="aduan-chevron text-muted-tirta" aria-hidden="true">&#9662;</span>
        </div>

        <div class="collapse" id="<?= $collapseId ?>">
          <div class="pt-3">
        <p class="info-line mb-4">
          Pelanggan: <?= e($a['pelanggan']) ?><span class="sep">|</span>
          Kategori: <?= e($a['kategori']) ?><span class="sep">|</span>
          Wilayah: <?= e($a['wilayah']) ?> - <?= e($a['alamat']) ?>
        </p>

        <?php render_riwayat($tindakLanjut); ?>

        <?php if ($bisaUpdate): ?>
          <form method="post" action="petugas_dashboard.php" class="update-section">
            <?= csrf_input() ?>
            <input type="hidden" name="aksi" value="update_status">
            <input type="hidden" name="id_pengaduan" value="<?= (int) $a['id_pengaduan'] ?>">

            <label class="form-label fw-semibold mb-2">Status Baru</label>
            <div class="mb-3">
              <select name="status_baru" class="form-select status-select" style="max-width: 240px;" required>
                <option value="" selected disabled>Pilih status baru</option>
                <?php foreach (TRANSISI_STATUS[$a['status']] as $s): ?>
                  <option value="<?= e($s) ?>"><?= e($s) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="row g-3 align-items-start">
              <div class="col-md-9">
                <textarea name="catatan" class="form-control catatan-input" rows="3" required
                          placeholder="Tanggapan / Catatan (Wajib diisi)"></textarea>
              </div>
              <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-simpan text-white">Simpan Pembaruan</button>
              </div>
            </div>
          </form>
        <?php else: ?>
          <p class="status-final update-section mb-0">
            Aduan ini sudah berstatus <?= e($a['status']) ?> dan tidak dapat diubah lagi.
          </p>
        <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>

    <?php if (!$daftarAduan): ?>
      <div class="riwayat-box text-center text-secondary">Tidak ada aduan tugas yang sesuai dengan filter.</div>
    <?php endif; ?>

  </div>
</main>
  </div>
</div>

<div class="modal fade" id="logoutConfirmation" tabindex="-1" aria-labelledby="logoutConfirmationLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="logoutConfirmationLabel">Konfirmasi Keluar</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">Apakah Anda yakin ingin keluar dari akun?</div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <a href="logout.php" class="btn btn-danger">Ya, Keluar</a>
      </div>
    </div>
  </div>
</div>

<script>
  // Aktifkan collapse card dengan keyboard.
  document.querySelectorAll('.aduan-toggle').forEach(function (toggle) {
    toggle.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        toggle.click();
      }
    });
  });

  // Placeholder catatan mengikuti status baru yang dipilih
  document.querySelectorAll('.status-select').forEach(function (sel) {
    sel.addEventListener('change', function () {
      var catatan = sel.closest('form').querySelector('.catatan-input');
      catatan.placeholder = sel.value === 'Ditolak'
        ? 'Tanggapan / Alasan Penolakan (Wajib diisi)'
        : 'Catatan Hasil Penanganan Lapangan (Wajib diisi)';
    });
  });
</script>

<?php require __DIR__ . '/footer.php'; ?>
