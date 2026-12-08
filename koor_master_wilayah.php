<?php
require_once __DIR__ . '/backend.php';
require_once __DIR__ . '/tampilan.php';
require_login('koordinator');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('danger', 'Sesi tidak valid. Silakan ulangi.');
        redirect('koor_master_wilayah.php');
    }
    $id = (int) ($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    $hasil = $aksi === 'toggle'
        ? ubah_aktif_master('wilayah', $id)
        : ($aksi === 'hapus'
        ? hapus_master('wilayah', $id)
        : simpan_master('wilayah', $id, (string) ($_POST['kode'] ?? ''), (string) ($_POST['nama'] ?? '')));
    set_flash($hasil['ok'] ? 'success' : 'danger', $hasil['pesan']);
    redirect('koor_master_wilayah.php');
}

$edit = isset($_GET['ubah']) ? ambil_master_satu('wilayah', (int) $_GET['ubah']) : null;
$rows = ambil_master('wilayah');
$judulHalaman = 'Master Wilayah';
$tanpaNavbar = true;
$bodyClass = 'dashboard-layout';
require __DIR__ . '/header.php';
?>
<div class="dashboard-shell">
  <?php $koorAktif = 'master'; $koorSubAktif = 'wilayah'; require __DIR__ . '/koor_sidebar.php'; ?>
  <div class="dashboard-content">
    <header class="dashboard-page-header"><h1 class="h2 mb-1">Data Master Wilayah</h1><p class="mb-0">Tambah, ubah, atau hapus wilayah layanan.</p></header>
    <main class="dashboard-main">
      <?php tampilkan_flash(); ?>
      <form method="post" action="koor_master_wilayah.php" class="row g-3 align-items-end mb-4">
        <?= csrf_input() ?>
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <input type="hidden" name="aksi" value="simpan">
        <div class="col-md-3"><label for="kode" class="form-label">Kode Wilayah</label><input id="kode" name="kode" class="form-control" value="<?= e($edit['kode'] ?? '') ?>" placeholder="WLY-05" required <?= $edit ? 'readonly' : '' ?>></div>
        <div class="col-md-6"><label for="nama" class="form-label">Nama Wilayah</label><input id="nama" name="nama" class="form-control" value="<?= e($edit['nama'] ?? '') ?>" required></div>
        <div class="col-md-3 d-flex gap-2"><button class="btn btn-tirta flex-fill" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Wilayah' ?></button><?php if ($edit): ?><a class="btn btn-outline-secondary" href="koor_master_wilayah.php">Batal</a><?php endif; ?></div>
      </form>
      <div class="table-responsive">
        <table class="table table-bordered master-data-table align-middle">
          <thead><tr><th>Kode</th><th>Nama Wilayah</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $row): ?><tr>
              <td class="fw-semibold"><?= e($row['kode']) ?></td><td><?= e($row['nama']) ?></td><td><?= $row['aktif'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
              <td class="text-end"><a class="btn btn-sm btn-outline-primary me-1" href="koor_master_wilayah.php?ubah=<?= (int) $row['id'] ?>">Ubah</a><form method="post" action="koor_master_wilayah.php" class="d-inline"><?= csrf_input() ?><input type="hidden" name="aksi" value="toggle"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn btn-sm btn-outline-secondary me-1" type="submit"><?= $row['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#hapusWilayahModal" data-wilayah-id="<?= (int) $row['id'] ?>" data-wilayah-nama="<?= e($row['nama']) ?>">Hapus</button>
              </td>
            </tr><?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="4" class="text-center">Belum ada wilayah.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</div>
<div class="modal fade" id="hapusWilayahModal" tabindex="-1" aria-labelledby="hapusWilayahModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="hapusWilayahModalLabel">Konfirmasi Hapus Wilayah</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p>Yakin ingin menghapus wilayah <strong id="namaWilayahHapus">wilayah ini</strong>?</p>
        <p class="small text-muted mb-0">Jika wilayah sudah dipakai aduan, data hanya dinonaktifkan.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <form method="post" action="koor_master_wilayah.php">
          <?= csrf_input() ?>
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id" id="idWilayahHapus" value="">
          <button type="submit" class="btn btn-danger">Ya, Hapus</button>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
  document.getElementById('hapusWilayahModal').addEventListener('show.bs.modal', function (event) {
    var trigger = event.relatedTarget;
    document.getElementById('idWilayahHapus').value = trigger.getAttribute('data-wilayah-id');
    document.getElementById('namaWilayahHapus').textContent = trigger.getAttribute('data-wilayah-nama');
  });
</script>
<?php require __DIR__ . '/footer.php'; ?>
