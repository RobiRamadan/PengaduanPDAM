<?php
require_once __DIR__ . '/backend.php';
require_once __DIR__ . '/tampilan.php';
require_login('koordinator');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('danger', 'Sesi tidak valid. Silakan ulangi.');
        redirect('koor_master_petugas.php');
    }
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'hapus') {
        $hasil = hapus_petugas((int) ($_POST['id'] ?? 0));
    } elseif ($aksi === 'toggle') {
        $hasil = ubah_aktif_petugas((int) ($_POST['id'] ?? 0));
    } elseif ($aksi === 'tambah') {
        $hasil = tambah_petugas(
            (string) ($_POST['akun'] ?? ''),
            (string) ($_POST['nama'] ?? ''),
            (string) ($_POST['password'] ?? '')
        );
    } elseif ($aksi === 'ubah') {
        $hasil = ubah_petugas(
            (int) ($_POST['id'] ?? 0),
            (string) ($_POST['nama'] ?? ''),
            (string) ($_POST['password'] ?? '')
        );
    } else {
        $hasil = ['ok' => false, 'pesan' => 'Aksi petugas tidak valid.'];
    }
    set_flash($hasil['ok'] ? 'success' : 'danger', $hasil['pesan']);
    redirect('koor_master_petugas.php');
}

$petugasEdit = null;
if (isset($_GET['ubah'])) {
    $petugasEdit = ambil_petugas_satu((int) $_GET['ubah']);
    if (!$petugasEdit) {
        set_flash('danger', 'Akun petugas tidak ditemukan.');
        redirect('koor_master_petugas.php');
    }
}

$daftarPetugas = ambil_daftar_petugas_lengkap();
$judulHalaman = 'Master Petugas';
$tanpaNavbar = true;
$bodyClass = 'dashboard-layout';
require __DIR__ . '/header.php';
?>
<div class="dashboard-shell">
  <?php $koorAktif = 'master'; $koorSubAktif = 'petugas'; require __DIR__ . '/koor_sidebar.php'; ?>
  <div class="dashboard-content">
    <header class="dashboard-page-header"><h1 class="h2 mb-1">Data Master Petugas</h1><p class="mb-0">Kelola akun, status, dan data petugas lapangan.</p></header>
    <main class="dashboard-main">
      <?php tampilkan_flash(); ?>
      <form method="post"       action="koor_master_petugas.php" class="row g-3 align-items-end mb-4">
        <?= csrf_input() ?>
        <input type="hidden" name="aksi" value="<?= $petugasEdit ? 'ubah' : 'tambah' ?>">
        <?php if ($petugasEdit): ?><input type="hidden" name="id" value="<?= (int) $petugasEdit['id_pengguna'] ?>"><?php endif; ?>
        <div class="col-md-4">
          <label for="namaPetugas" class="form-label">Nama Petugas</label>
          <input type="text" class="form-control" id="namaPetugas" name="nama" maxlength="100" required value="<?= e($petugasEdit['nama_simulasi'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label for="akunPetugas" class="form-label">Username</label>
          <input type="text" class="form-control" id="akunPetugas" <?= $petugasEdit ? 'readonly' : 'name="akun" minlength="3" maxlength="20" required' ?> value="<?= e($petugasEdit['akun'] ?? '') ?>">
        </div>
        <div class="col-md-3">
          <label for="passwordPetugas" class="form-label"><?= $petugasEdit ? 'Password Baru (opsional)' : 'Password Awal' ?></label>
          <input type="password" class="form-control" id="passwordPetugas" name="password" minlength="8" <?= $petugasEdit ? '' : 'required' ?> autocomplete="new-password">
        </div>
        <div class="col-md-2 d-grid">
          <button type="submit" class="btn btn-tirta"><?= $petugasEdit ? 'Simpan Perubahan' : 'Tambah' ?></button>
          <?php if ($petugasEdit): ?><a           href="koor_master_petugas.php" class="btn btn-outline-secondary mt-2">Batal</a><?php endif; ?>
        </div>
      </form>
      <div class="table-responsive">
        <table class="table table-bordered master-data-table align-middle">
          <thead><tr><th>Nama</th><th>Username</th><th>Status</th><th>Jumlah Aduan</th><th class="text-end">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($daftarPetugas as $petugas): ?><tr>
              <td><?= e($petugas['nama_simulasi']) ?></td>
              <td><?= e($petugas['akun']) ?></td>
              <td><span class="badge <?= (int) $petugas['aktif'] ? 'bg-success' : 'bg-secondary' ?>"><?= (int) $petugas['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
              <td><?= (int) $petugas['jumlah_aduan'] ?></td>
              <td class="text-end">
                <a class="btn btn-sm btn-outline-primary"                 href="koor_master_petugas.php?ubah=<?= (int) $petugas['id_pengguna'] ?>">Ubah</a>
                <form method="post"                 action="koor_master_petugas.php" class="d-inline">
                  <?= csrf_input() ?>
                  <input type="hidden" name="aksi" value="toggle">
                  <input type="hidden" name="id" value="<?= (int) $petugas['id_pengguna'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-secondary"><?= (int) $petugas['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                </form>
                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#hapusPetugasModal" data-petugas-id="<?= (int) $petugas['id_pengguna'] ?>" data-petugas-nama="<?= e($petugas['nama_simulasi']) ?>">Hapus</button>
              </td>
            </tr><?php endforeach; ?>
            <?php if (!$daftarPetugas): ?><tr><td colspan="5" class="text-center">Belum ada akun petugas.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</div>
<div class="modal fade" id="hapusPetugasModal" tabindex="-1" aria-labelledby="hapusPetugasModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="hapusPetugasModalLabel">Konfirmasi Hapus Petugas</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p>Yakin ingin menghapus akun <strong id="namaPetugasHapus">petugas ini</strong>?</p>
        <p class="small text-muted mb-0">Jika petugas sudah digunakan pada aduan atau riwayat tindak lanjut, akun akan dinonaktifkan agar riwayat tetap terbaca. Jika belum digunakan, akun akan dihapus.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <form method="post"         action="koor_master_petugas.php">
          <?= csrf_input() ?>
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id" id="idPetugasHapus" value="">
          <button type="submit" class="btn btn-danger">Ya, Hapus</button>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
  document.getElementById('hapusPetugasModal').addEventListener('show.bs.modal', function (event) {
    var trigger = event.relatedTarget;
    document.getElementById('idPetugasHapus').value = trigger.getAttribute('data-petugas-id');
    document.getElementById('namaPetugasHapus').textContent = trigger.getAttribute('data-petugas-nama');
  });
</script>
<?php require __DIR__ . '/footer.php'; ?>
