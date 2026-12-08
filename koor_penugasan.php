<?php
require_once __DIR__ . '/backend.php';
require_once __DIR__ . '/tampilan.php';
require_login('koordinator');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('danger', 'Sesi tidak valid. Silakan ulangi.');
        redirect('koor_penugasan.php');
    }
    if (($_POST['aksi'] ?? '') === 'tugaskan') {
        $hasil = tugaskan_petugas(
            (int) ($_POST['id_pengaduan'] ?? 0),
            (int) ($_POST['id_petugas'] ?? 0),
            (int) $_SESSION['id_pengguna']
        );
        set_flash($hasil['ok'] ? 'success' : 'danger', $hasil['pesan']);
        redirect('koor_penugasan.php');
    }
}

$status = in_array($_GET['status'] ?? '', STATUS_LIST, true) ? $_GET['status'] : '';
$filter = [
    'cari' => trim($_GET['cari'] ?? ''),
    'kategori' => (int) ($_GET['kategori'] ?? 0),
    'wilayah' => (int) ($_GET['wilayah'] ?? 0),
    'dari' => valid_tanggal($_GET['dari'] ?? '') ? $_GET['dari'] : '',
    'sampai' => valid_tanggal($_GET['sampai'] ?? '') ? $_GET['sampai'] : '',
    'status' => $status,
];
$daftarAduan = cari_aduan([], [], $filter);
$kategoriList = ambil_semua_kategori();
$wilayahList = ambil_master('wilayah');
$petugasList = ambil_daftar_petugas();

$judulHalaman = 'Aduan dan Penugasan';
$tanpaNavbar = true;
$bodyClass = 'dashboard-layout';
require __DIR__ . '/header.php';
?>
<div class="dashboard-shell">
  <?php $koorAktif = 'penugasan'; require __DIR__ . '/koor_sidebar.php'; ?>
  <div class="dashboard-content">
    <header class="dashboard-page-header">
      <h1 class="h2 mb-1">Aduan &amp; Penugasan</h1>
      <p class="mb-0">Cari aduan dan tugaskan petugas lapangan.</p>
    </header>
    <main class="dashboard-main">
      <?php tampilkan_flash(); ?>
      <div class="card bg-white border-0 shadow-sm p-3 mb-4">
        <h6 class="fw-bold mb-3">
          <button class="btn btn-link p-0 text-body text-decoration-none fw-bold" type="button"
                  data-bs-toggle="collapse" data-bs-target="#collapseFilterPenugasan"
                  aria-expanded="true" aria-controls="collapseFilterPenugasan">
            <i class="bi bi-funnel" aria-hidden="true"></i> Pencarian &amp; Filter
          </button>
        </h6>
        <div class="collapse show" id="collapseFilterPenugasan">
          <form method="get" action="koor_penugasan.php" id="filterPenugasan">
        <div class="row g-2 align-items-end">
          <div class="col-md-2">
            <label for="cari" class="form-label small">Cari Nomor Aduan</label>
            <input type="text" class="form-control" id="cari" name="cari" value="<?= e($filter['cari']) ?>" placeholder="Contoh: ADU-20261128-003">
          </div>
          <div class="col-md-2">
            <label for="kategori" class="form-label small">Kategori</label>
            <select class="form-select" id="kategori" name="kategori" aria-label="Kategori">
              <option value="0">Semua Kategori</option>
              <?php foreach ($kategoriList as $kategori): ?>
                <option value="<?= (int) $kategori['id_kategori'] ?>" <?= $filter['kategori'] === (int) $kategori['id_kategori'] ? 'selected' : '' ?>><?= e($kategori['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label for="wilayah" class="form-label small">Wilayah</label>
            <select class="form-select" id="wilayah" name="wilayah">
              <option value="0">Semua Wilayah</option>
              <?php foreach ($wilayahList as $wilayah): ?>
                <option value="<?= (int) $wilayah['id'] ?>" <?= $filter['wilayah'] === (int) $wilayah['id'] ? 'selected' : '' ?>><?= e($wilayah['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label for="status" class="form-label small">Status</label>
            <select class="form-select" id="status" name="status" aria-label="Status">
              <option value="">Semua Status</option>
              <?php foreach (STATUS_LIST as $s): ?>
                <option value="<?= e($s) ?>" <?= $filter['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label for="dari" class="form-label small">Dari Tanggal</label>
            <input type="date" class="form-control" id="dari" name="dari" value="<?= e($filter['dari']) ?>" aria-label="Dari tanggal">
          </div>
          <div class="col-md-2">
            <label for="sampai" class="form-label small">Sampai Tanggal</label>
            <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($filter['sampai']) ?>" aria-label="Sampai tanggal">
          </div>
        </div>
        <div class="d-flex justify-content-start gap-2 mt-2">
          <a href="koor_penugasan.php" class="btn btn-outline-secondary">Reset</a>
          <button type="submit" class="btn btn-tirta">Tampilkan</button>
        </div>
          </form>
        </div>
      </div>

      <?php foreach ($daftarAduan as $a):
        $tindakLanjut = ambil_tindak_lanjut((int) $a['id_pengaduan']);
        $collapseId = 'koor-aduan-' . (int) $a['id_pengaduan'];
      ?>
        <article class="aduan-card">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 aduan-toggle" role="button" tabindex="0"
               data-bs-toggle="collapse" data-bs-target="#<?= $collapseId ?>" aria-expanded="false" aria-controls="<?= $collapseId ?>">
            <div class="d-flex flex-wrap align-items-center gap-3">
              <h2 class="h5 fw-bold mb-0">Nomor Aduan: <?= e($a['nomor_aduan']) ?></h2>
              <span class="badge rounded-pill status-badge <?= badge_class($a['status']) ?>"><?= e($a['status']) ?></span>
            </div>
            <span class="aduan-chevron text-muted-tirta" aria-hidden="true">&#9662;</span>
          </div>
          <div class="collapse" id="<?= $collapseId ?>">
            <div class="pt-3">
              <div class="row mb-3">
                <div class="col-md-6 mb-3 mb-md-0"><div class="label-small">Nama Pelanggan</div><div class="value"><?= e($a['pelanggan']) ?></div></div>
                <div class="col-md-6"><div class="label-small">Waktu Masuk</div><div class="value"><?= e(format_waktu($a['waktu_masuk'])) ?></div></div>
              </div>
              <div class="row mb-3">
                <div class="col-md-6 mb-3 mb-md-0"><div class="label-small">Kategori</div><div class="value"><?= e($a['kategori']) ?></div></div>
                <div class="col-md-6"><div class="label-small">Petugas Lapangan</div><div class="value"><?= e($a['petugas'] ?? 'Belum ditugaskan') ?></div></div>
              </div>
              <div class="mb-3"><div class="label-small">Wilayah &amp; Alamat Rumah</div><div class="value"><?= e($a['wilayah']) ?> - <?= e($a['alamat']) ?></div></div>
              <div class="mb-4"><div class="label-small">Uraian Keluhan</div><div class="value"><?= e($a['uraian']) ?></div></div>
              <?php render_riwayat($tindakLanjut); ?>

              <?php if ($a['status'] === 'Diajukan'): ?>
                <form method="post"                 action="koor_penugasan.php" class="assign-box">
                  <?= csrf_input() ?>
                  <input type="hidden" name="aksi" value="tugaskan">
                  <input type="hidden" name="id_pengaduan" value="<?= (int) $a['id_pengaduan'] ?>">
                  <label class="form-label fw-semibold mb-2">Tugaskan Petugas</label>
                  <div class="row g-2 align-items-center">
                    <div class="col-md-7"><select name="id_petugas" class="form-select" required>
                      <option value="" disabled <?= $a['id_petugas'] ? '' : 'selected' ?>>Pilih petugas lapangan</option>
                      <?php foreach ($petugasList as $p): ?>
                        <option value="<?= (int) $p['id_pengguna'] ?>" <?= (int) $a['id_petugas'] === (int) $p['id_pengguna'] ? 'selected' : '' ?>><?= e($p['nama_simulasi']) ?></option>
                      <?php endforeach; ?>
                    </select></div>
                    <div class="col-md-5 d-grid"><button type="submit" class="btn btn-tirta">Tugaskan</button></div>
                  </div>
                  <p class="small text-muted-tirta mt-2 mb-0">Status aduan tetap Diajukan sampai petugas memulai penanganan.</p>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
      <?php if (!$daftarAduan): ?><div class="riwayat-box text-center text-secondary">Tidak ada aduan yang sesuai dengan filter.</div><?php endif; ?>
    </main>
  </div>
</div>
<script>
document.querySelectorAll('.aduan-toggle').forEach(function (toggle) {
  toggle.addEventListener('keydown', function (event) {
    if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); toggle.click(); }
  });
});
</script>
<?php require __DIR__ . '/footer.php'; ?>
