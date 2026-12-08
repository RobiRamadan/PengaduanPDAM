<?php
/**
 * index.php - Halaman Warga
 * - Tab Formulir Aduan : data pelanggan readonly, warga memilih kategori dan menulis uraian.
 * - Tab Riwayat Aduan  : hanya aduan milik warga yang login.
 *                        Akses nomor aduan milik orang lain lewat URL ditolak (403).
 * Semua query ada di backend.php.
 */
require_once __DIR__ . '/backend.php';
require_once __DIR__ . '/tampilan.php';

require_login('warga');

$idWarga = (int) $_SESSION['id_pengguna'];
$pelanggan = ambil_data_pelanggan($idWarga);
$kategoriList = ambil_semua_kategori();

/* ---------- Proses pengajuan aduan ---------- */
$errorForm = '';
$nilaiKategori = '';
$nilaiUraian = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'ajukan') {
    if (!csrf_valid()) {
        set_flash('danger', 'Sesi tidak valid. Silakan ulangi pengajuan.');
        redirect('index.php');
    }

    $tokenKirim = (string) ($_POST['token_form'] ?? '');
    if ($tokenKirim === '' || !isset($_SESSION['token_form']) || !hash_equals($_SESSION['token_form'], $tokenKirim)) {
        set_flash('warning', 'Pengaduan ini sudah dikirim atau formulir sudah kedaluwarsa. Periksa Riwayat Aduan.');
        redirect('index.php?tab=riwayat');
    }
    unset($_SESSION['token_form']);

    $nilaiKategori = (int) ($_POST['kategori'] ?? 0);
    $nilaiUraian = trim($_POST['uraian'] ?? '');

    $hasil = ajukan_aduan($idWarga, $nilaiKategori, $nilaiUraian);

    if ($hasil['ok']) {
        set_flash('success', $hasil['pesan']);
        redirect('index.php?tab=riwayat');
    }

    $errorForm = $hasil['pesan'];
}

/* ---------- Filter & riwayat ---------- */
$nomorDetail = trim($_GET['nomor'] ?? '');
$status = in_array($_GET['status'] ?? '', STATUS_LIST, true) ? $_GET['status'] : '';

$filter = [
    'cari'     => trim($_GET['cari'] ?? ''),
    'kategori' => (int) ($_GET['kategori'] ?? 0),
    'dari'     => valid_tanggal($_GET['dari'] ?? '') ? $_GET['dari'] : '',
    'sampai'   => valid_tanggal($_GET['sampai'] ?? '') ? $_GET['sampai'] : '',
    'status'   => $status,
];

$pesanRiwayat = '';
$aduanList = [];

if ($nomorDetail !== '') {
    $akses = cek_akses_aduan($idWarga, $nomorDetail);

    if ($akses === 'ok') {
        $aduanList = cari_aduan(['pg.id_warga = ?', 'pg.nomor_aduan = ?'], [$idWarga, $nomorDetail]);
    } elseif ($akses === 'ditolak') {
        http_response_code(403);
        $pesanRiwayat = 'Akses ditolak. Aduan ini bukan milik Anda.';
    } else {
        http_response_code(404);
        $pesanRiwayat = 'Aduan dengan nomor tersebut tidak ditemukan.';
    }
} else {
    $aduanList = cari_aduan(['pg.id_warga = ?'], [$idWarga], $filter);
}

/* ---------- Tab aktif ---------- */
$tabAktif = (($_GET['tab'] ?? '') === 'riwayat' || $nomorDetail !== '') ? 'riwayat' : 'form';
if ($errorForm !== '') {
    $tabAktif = 'form';
}

$tokenForm = bin2hex(random_bytes(16));
$_SESSION['token_form'] = $tokenForm;

$judulHalaman = 'Pengaduan Warga';
$logoutIconOnly = true;
$bodyClass = 'warga-dashboard-layout';
require __DIR__ . '/header.php';
?>
<main class="container pb-5" style="max-width: 1100px;">
  <div class="main-card mt-5">

    <?php tampilkan_flash(); ?>

    <!-- Navigasi tab -->
    <div class="tab-switch d-flex mb-5">
      <button type="button" class="tab-btn <?= $tabAktif === 'form' ? 'active' : '' ?>" data-tab="form">Formulir Aduan</button>
      <button type="button" class="tab-btn <?= $tabAktif === 'riwayat' ? 'active' : '' ?>" data-tab="riwayat">Riwayat Aduan</button>
    </div>

    <!-- ============ TAB FORMULIR ADUAN ============ -->
    <section id="tab-form" class="tab-section" style="display: <?= tampil_tab($tabAktif, 'form') ?>;">

      <?php if ($errorForm !== ''): ?>
        <div class="alert alert-danger"><?= e($errorForm) ?></div>
      <?php endif; ?>

      <form method="post" action="index.php" id="formAduan">
        <input type="hidden" name="token_form" value="<?= e($tokenForm) ?>">
        <?= csrf_input() ?>
        <input type="hidden" name="aksi" value="ajukan">

        <h5 class="section-title mb-1">Data Pelanggan</h5>
        <p class="text-muted-tirta small mb-3">Terisi otomatis dari akun Anda · Data ini tidak dapat diubah.</p>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="nomorPelanggan" class="form-label">Nomor Pelanggan PDAM</label>
            <input type="text" class="form-control" id="nomorPelanggan" value="<?= e($pelanggan['akun']) ?>" readonly>
          </div>
          <div class="col-md-6">
            <label for="namaPelanggan" class="form-label">Nama Pelanggan</label>
            <input type="text" class="form-control" id="namaPelanggan" value="<?= e($pelanggan['nama_simulasi']) ?>" readonly>
          </div>
        </div>

        <div class="mb-3">
          <label for="wilayah" class="form-label">Kecamatan</label>
          <input type="text" class="form-control" id="wilayah" value="<?= e($pelanggan['wilayah']) ?>" readonly>
        </div>

        <div class="mb-4">
          <label for="alamat" class="form-label">Alamat Rumah</label>
          <textarea class="form-control" id="alamat" rows="2" readonly><?= e($pelanggan['alamat']) ?></textarea>
        </div>

        <hr class="my-4">

        <h5 class="section-title mb-1">Rincian Pengaduan</h5>
        <p class="text-muted-tirta small mb-3">Kolom bertanda * wajib diisi.</p>

        <div class="mb-3">
          <label for="kategori" class="form-label">Kategori Pengaduan *</label>
          <select class="form-select" id="kategori" name="kategori" required>
            <option value="" disabled <?= $nilaiKategori === '' ? 'selected' : '' ?>>Pilih kategori pengaduan</option>
            <?php foreach ($kategoriList as $k): ?>
              <option value="<?= (int) $k['id_kategori'] ?>" <?= $nilaiKategori === (int) $k['id_kategori'] ? 'selected' : '' ?>>
                <?= e($k['nama']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-4">
          <label for="uraian" class="form-label">Uraian Keluhan *</label>
          <textarea class="form-control" id="uraian" name="uraian" rows="6" required
                    placeholder="Jelaskan keluhan Anda, sejak kapan terjadi, dan lokasi yang terdampak..."><?= e($nilaiUraian) ?></textarea>
          <div class="form-text">Sertakan rincian yang dapat membantu petugas memahami permasalahan Anda.</div>
        </div>

        <button type="submit" id="btnKirim" class="btn btn-tirta w-100 py-2">Kirim Pengaduan</button>
      </form>
    </section>

    <!-- ============ TAB RIWAYAT ADUAN ============ -->
    <section id="tab-riwayat" class="tab-section" style="display: <?= tampil_tab($tabAktif, 'riwayat') ?>;">

      <div class="card bg-white border-0 shadow-sm p-3 mb-4">
        <h6 class="fw-bold mb-3">
          <button class="btn btn-link p-0 text-body text-decoration-none fw-bold collapsed" type="button"
                  data-bs-toggle="collapse" data-bs-target="#collapseFilterRiwayat"
                  aria-expanded="false" aria-controls="collapseFilterRiwayat">
            <i class="bi bi-funnel" aria-hidden="true"></i> Pencarian &amp; Filter
          </button>
        </h6>
        <div class="collapse" id="collapseFilterRiwayat">
          <form method="get" action="index.php" id="filterRiwayat">
        <input type="hidden" name="tab" value="riwayat">
        <div class="row g-2 align-items-end">
          <div class="col-md-3">
            <label for="cari" class="form-label small">Cari Nomor Aduan</label>
            <input type="text" class="form-control" id="cari" name="cari" value="<?= e($filter['cari']) ?>"
                   placeholder="Contoh: ADU-20261128-003">
          </div>
          <div class="col-md">
            <label for="kategoriFilter" class="form-label small">Kategori</label>
            <select class="form-select" id="kategoriFilter" name="kategori">
              <option value="0">Semua Kategori</option>
              <?php foreach ($kategoriList as $k): ?>
                <option value="<?= (int) $k['id_kategori'] ?>" <?= $filter['kategori'] === (int) $k['id_kategori'] ? 'selected' : '' ?>>
                  <?= e($k['nama']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md">
            <label for="status" class="form-label small">Status</label>
            <select class="form-select" id="status" name="status">
              <option value="">Semua Status</option>
              <?php foreach (STATUS_LIST as $s): ?>
                <option value="<?= e($s) ?>" <?= $filter['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md">
            <label for="dari" class="form-label small">Dari Tanggal</label>
            <input type="date" class="form-control" id="dari" name="dari" value="<?= e($filter['dari']) ?>">
          </div>
          <div class="col-md">
            <label for="sampai" class="form-label small">Sampai Tanggal</label>
            <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($filter['sampai']) ?>">
          </div>
        </div>
        <div class="d-flex justify-content-start gap-2 mt-2">
          <a href="index.php?tab=riwayat" class="btn btn-outline-secondary">Reset</a>
          <button type="submit" class="btn btn-tirta">Tampilkan</button>
        </div>
          </form>
        </div>
      </div>

      <?php if ($pesanRiwayat !== ''): ?>
        <div class="alert alert-danger"><?= e($pesanRiwayat) ?></div>
        <a href="index.php?tab=riwayat" class="btn btn-outline-secondary mb-3">Kembali ke semua aduan</a>
      <?php endif; ?>

      <?php foreach ($aduanList as $a):
        $tindakLanjut = ambil_tindak_lanjut((int) $a['id_pengaduan']);
        $collapseId = 'aduan-detail-' . (int) $a['id_pengaduan'];
      ?>
        <div class="aduan-card">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 aduan-toggle"
               role="button"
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
              <p class="text-muted-tirta small mb-3">Waktu Masuk: <?= e(format_waktu($a['waktu_masuk'])) ?></p>

              <div class="row mb-3">
                <div class="col-md-6 mb-3 mb-md-0">
                  <div class="label-small">Kategori</div>
                  <div class="value"><?= e($a['kategori']) ?></div>
                </div>
                <div class="col-md-6">
                  <div class="label-small">Petugas Lapangan</div>
                  <div class="value"><?= e($a['petugas'] ?? 'Belum ditugaskan.') ?></div>
                </div>
              </div>

              <div class="mb-3">
                <div class="label-small">Wilayah &amp; Lokasi</div>
                <div class="value"><?= e($a['wilayah']) ?> - <?= e($a['alamat']) ?></div>
              </div>

              <div class="mb-4">
                <div class="label-small">Uraian Keluhan</div>
                <div class="value"><?= e($a['uraian']) ?></div>
              </div>

              <?php if ($tindakLanjut): ?>
                <?php render_riwayat($tindakLanjut); ?>
              <?php else: ?>
                <h6 class="fw-bold mb-2">Riwayat Status dan Tindak Lanjut</h6>
                <div class="riwayat-empty">Belum ada catatan tindak lanjut. Aduan sedang menunggu pemeriksaan dan penugasan petugas oleh Koordinator.</div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if (!$aduanList && $pesanRiwayat === ''): ?>
        <div class="riwayat-empty text-center">Tidak ada aduan yang sesuai dengan filter.</div>
      <?php endif; ?>

    </section>

  </div>
</main>

<script>
  // Pindah tab tanpa reload halaman
  document.querySelectorAll('.tab-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var tujuan = btn.dataset.tab;
      document.querySelectorAll('.tab-btn').forEach(function (b) {
        b.classList.toggle('active', b === btn);
      });
      document.querySelectorAll('.tab-section').forEach(function (s) {
        s.style.display = s.id === 'tab-' + tujuan ? 'block' : 'none';
      });
    });
  });
</script>

<script>
  document.getElementById('formAduan').addEventListener('submit', function () {
    var btn = document.getElementById('btnKirim');
    btn.disabled = true;
    btn.textContent = 'Mengirim...';
  });
</script>

<?php require __DIR__ . '/footer.php'; ?>
