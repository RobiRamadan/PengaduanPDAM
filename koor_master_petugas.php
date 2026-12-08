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
    $hasil = $aksi === 'hapus'
        ? hapus_petugas((int) ($_POST['id'] ?? 0))
        : tambah_petugas((string) ($_POST['akun'] ?? ''), (string) ($_POST['nama'] ?? ''), (string) ($_POST['password'] ?? ''));
    set_flash($hasil['ok'] ? 'success' : 'danger', $hasil['pesan']);
    redirect('koor_master_petugas.php');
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
    <header class="dashboard-page-header"><h1 class="h2 mb-1">Data Master Petugas</h1><p class="mb-0">Tambah dan hapus akun petugas lapangan.</p></header>
    <main class="dashboard-main">
      <?php tampilkan_flash(); ?>
      <form method="post" action="koor_master_petugas.php" class="row g-3 align-items-end mb-4">
        <?= csrf_input() ?><input type="hidden" name="aksi" value="tambah">
        <div class="col-md-4"><label for="namaPetugas" class="form-label">Nama Petugas</label><input type="text" class="form-control" id="namaPetugas" name="nama" maxlength="100" required></div>
        <div class="col-md-3"><label for="akunPetugas" class="form-label">Username</label><input type="text" class="form-control" id="akunPetugas" name="akun" minlength="3" maxlength="20" required></div>
        <div class="col-md-3"><label for="passwordPetugas" class="form-label">Password Awal</label><input type="password" class="form-control" id="passwordPetugas" name="password" minlength="8" required></div>
        <div class="col-md-2 d-grid"><button type="submit" class="btn btn-tirta">Tambah</button></div>
      </form>
      <div class="table-responsive">
        <table class="table table-bordered master-data-table align-middle">
          <thead><tr><th>Nama</th><th>Username</th><th>Jumlah Aduan</th><th class="text-end">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($daftarPetugas as $petugas): ?><tr>
              <td><?= e($petugas['nama_simulasi']) ?></td><td><?= e($petugas['akun']) ?></td><td><?= (int) $petugas['jumlah_aduan'] ?></td>
              <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#hapusPetugasModal" data-petugas-id="<?= (int) $petugas['id_pengguna'] ?>" data-petugas-nama="<?= e($petugas['nama_simulasi']) ?>">Hapus</button>
              </td>
            </tr><?php endforeach; ?>
            <?php if (!$daftarPetugas): ?><tr><td colspan="4" class="text-center">Belum ada akun petugas.</td></tr><?php endif; ?>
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
        <p class="small text-muted mb-0">Akun yang masih tercatat pada aduan atau riwayat tindak lanjut tidak dapat dihapus.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <form method="post" action="koor_master_petugas.php">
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
