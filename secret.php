<?php
require_once __DIR__ . '/backend.php';
require_once __DIR__ . '/tampilan.php';
require_login('koordinator');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('danger', 'Sesi tidak valid. Silakan ulangi.');
        redirect('secret.php');
    }

    $aksi = (string) ($_POST['aksi'] ?? '');
    if ($aksi === 'tambah_pengguna') {
        $hasil = tambah_pengguna_admin(
            (string) ($_POST['akun'] ?? ''),
            (string) ($_POST['nama'] ?? ''),
            (string) ($_POST['password'] ?? ''),
            (string) ($_POST['peran'] ?? ''),
            (int) ($_POST['id_wilayah'] ?? 0),
            (string) ($_POST['alamat'] ?? '')
        );
    } elseif ($aksi === 'hapus_pengguna') {
        $hasil = hapus_pengguna_admin(
            (int) ($_POST['id_pengguna'] ?? 0),
            (int) $_SESSION['id_pengguna']
        );
    } elseif ($aksi === 'hapus_semua_aduan') {
        $hasil = hapus_semua_aduan_admin();
    } else {
        $hasil = gagal('Aksi tidak valid.');
    }

    set_flash($hasil['ok'] ? 'success' : 'danger', $hasil['pesan']);
    redirect('secret.php');
}

$penggunaList = ambil_pengguna_admin();
$aduanList = ambil_aduan_admin();
$wilayahList = array_values(array_filter(
    ambil_master('wilayah'),
    static fn($wilayah) => (int) $wilayah['aktif'] === 1
));
$judulHalaman = 'Pengelolaan Sistem';
$tanpaNavbar = true;
$bodyClass = 'dashboard-layout';
require __DIR__ . '/header.php';
?>
<div class="dashboard-shell">
  <?php $koorAktif = 'stats'; require __DIR__ . '/koor_sidebar.php'; ?>
  <div class="dashboard-content">
    <header class="dashboard-page-header">
      <h1 class="h2 mb-1">Pengelolaan Sistem</h1>
      <p class="mb-0">Kelola akun pengguna dan data aduan.</p>
    </header>
    <main class="dashboard-main">
      <?php tampilkan_flash(); ?>

      <section class="chart-box mb-4">
        <h2 class="h5 fw-bold mb-3">Tambah Pengguna</h2>
        <form method="post" action="secret.php" class="row g-3 align-items-end">
          <?= csrf_input() ?>
          <input type="hidden" name="aksi" value="tambah_pengguna">
          <div class="col-md-3">
            <label for="namaPengguna" class="form-label">Nama</label>
            <input type="text" class="form-control" id="namaPengguna" name="nama" maxlength="100" required>
          </div>
          <div class="col-md-3">
            <label for="akunPengguna" class="form-label">ID Pelanggan / Username</label>
            <input type="text" class="form-control" id="akunPengguna" name="akun" minlength="3" maxlength="20" required>
          </div>
          <div class="col-md-2">
            <label for="peranPengguna" class="form-label">Role</label>
            <select class="form-select" id="peranPengguna" name="peran" required>
              <option value="warga">Warga</option>
              <option value="petugas">Petugas</option>
              <option value="koordinator">Koordinator</option>
            </select>
          </div>
          <div class="col-md-2">
            <label for="passwordPengguna" class="form-label">Password awal</label>
            <input type="password" class="form-control" id="passwordPengguna" name="password" minlength="8" autocomplete="new-password" required>
          </div>
          <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-tirta">Tambah</button>
          </div>
          <div class="col-md-4" id="wilayahPenggunaWrap">
            <label for="wilayahPengguna" class="form-label">Wilayah warga</label>
            <select class="form-select" id="wilayahPengguna" name="id_wilayah" required>
              <option value="">Pilih wilayah</option>
              <?php foreach ($wilayahList as $wilayah): ?>
                <option value="<?= (int) $wilayah['id'] ?>"><?= e($wilayah['nama']) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (!$wilayahList): ?>
              <div class="form-text text-danger">Tambahkan wilayah aktif sebelum membuat akun warga.</div>
            <?php endif; ?>
          </div>
          <div class="col-md-8" id="alamatPenggunaWrap">
            <label for="alamatPengguna" class="form-label">Alamat warga <span class="text-muted">(opsional)</span></label>
            <input type="text" class="form-control" id="alamatPengguna" name="alamat" maxlength="255">
          </div>
        </form>
      </section>

      <section class="chart-box mb-4">
        <h2 class="h5 fw-bold mb-3">Daftar Pengguna</h2>
        <div class="table-responsive">
          <table class="table table-bordered master-data-table align-middle mb-0">
            <thead>
              <tr><th>Nama</th><th>ID / Username</th><th>Role</th><th>Wilayah</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
              <?php foreach ($penggunaList as $pengguna): ?>
                <tr>
                  <td><?= e($pengguna['nama_simulasi']) ?></td>
                  <td><?= e($pengguna['akun']) ?></td>
                  <td><?= e(ucfirst($pengguna['peran'])) ?></td>
                  <td><?= e($pengguna['wilayah'] ?? '-') ?></td>
                  <td>
                    <span class="badge <?= (int) $pengguna['aktif'] ? 'bg-success' : 'bg-secondary' ?>">
                      <?= (int) $pengguna['aktif'] ? 'Aktif' : 'Nonaktif' ?>
                    </span>
                  </td>
                  <td class="text-end">
                    <?php if ((int) $pengguna['id_pengguna'] === (int) $_SESSION['id_pengguna']): ?>
                      <span class="text-muted small">Akun Anda</span>
                    <?php else: ?>
                      <button type="button" class="btn btn-sm btn-outline-danger"
                              data-bs-toggle="modal" data-bs-target="#hapusPenggunaModal"
                              data-pengguna-id="<?= (int) $pengguna['id_pengguna'] ?>"
                              data-pengguna-nama="<?= e($pengguna['nama_simulasi']) ?>">
                        Hapus
                      </button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$penggunaList): ?>
                <tr><td colspan="6" class="text-center">Belum ada pengguna.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="chart-box mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div>
            <h2 class="h5 fw-bold mb-1">Daftar Aduan</h2>
            <p class="small text-muted-tirta mb-0"><?= count($aduanList) ?> aduan tercatat</p>
          </div>
          <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#hapusSemuaAduanModal"
                  <?= !$aduanList ? 'disabled' : '' ?>>
            Hapus Semua Aduan
          </button>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered master-data-table align-middle mb-0">
            <thead>
              <tr><th>Nomor Aduan</th><th>Warga</th><th>Kategori</th><th>Wilayah</th><th>Status</th><th>Waktu Masuk</th></tr>
            </thead>
            <tbody>
              <?php foreach ($aduanList as $aduan): ?>
                <tr>
                  <td class="fw-semibold"><?= e($aduan['nomor_aduan']) ?></td>
                  <td><?= e($aduan['warga']) ?></td>
                  <td><?= e($aduan['kategori']) ?></td>
                  <td><?= e($aduan['wilayah']) ?></td>
                  <td><span class="badge rounded-pill status-badge <?= badge_class($aduan['status']) ?>"><?= e($aduan['status']) ?></span></td>
                  <td><?= e(format_waktu($aduan['waktu_masuk'])) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$aduanList): ?>
                <tr><td colspan="6" class="text-center">Belum ada aduan.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>
</div>

<div class="modal fade" id="hapusPenggunaModal" tabindex="-1" aria-labelledby="hapusPenggunaModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="hapusPenggunaModalLabel">Konfirmasi Hapus Pengguna</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        Yakin ingin menghapus akun <strong id="namaPenggunaHapus">pengguna ini</strong>?
        <p class="small text-muted mt-2 mb-0">Jika akun memiliki riwayat aduan, akun akan dinonaktifkan agar riwayat tetap utuh.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <form method="post" action="secret.php">
          <?= csrf_input() ?>
          <input type="hidden" name="aksi" value="hapus_pengguna">
          <input type="hidden" name="id_pengguna" id="idPenggunaHapus" value="">
          <button type="submit" class="btn btn-danger">Ya, Hapus</button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="hapusSemuaAduanModal" tabindex="-1" aria-labelledby="hapusSemuaAduanModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="hapusSemuaAduanModalLabel">Hapus Semua Aduan</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        Tindakan ini menghapus semua aduan beserta riwayat tindak lanjutnya secara permanen. Akun dan data master tidak akan dihapus.
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <form method="post" action="secret.php">
          <?= csrf_input() ?>
          <input type="hidden" name="aksi" value="hapus_semua_aduan">
          <button type="submit" class="btn btn-danger">Ya, Hapus Semua</button>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
  const roleSelect = document.getElementById('peranPengguna');
  const regionWrap = document.getElementById('wilayahPenggunaWrap');
  const regionSelect = document.getElementById('wilayahPengguna');
  const addressWrap = document.getElementById('alamatPenggunaWrap');

  function updateCitizenFields() {
    const isCitizen = roleSelect.value === 'warga';
    regionWrap.hidden = !isCitizen;
    addressWrap.hidden = !isCitizen;
    regionSelect.required = isCitizen;
  }

  roleSelect.addEventListener('change', updateCitizenFields);
  updateCitizenFields();

  document.getElementById('hapusPenggunaModal').addEventListener('show.bs.modal', function (event) {
    const trigger = event.relatedTarget;
    document.getElementById('idPenggunaHapus').value = trigger.getAttribute('data-pengguna-id');
    document.getElementById('namaPenggunaHapus').textContent = trigger.getAttribute('data-pengguna-nama');
  });
</script>
<?php require __DIR__ . '/footer.php'; ?>
