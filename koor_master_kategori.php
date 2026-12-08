<?php
require_once __DIR__ . '/backend.php';
require_once __DIR__ . '/tampilan.php';
require_login('koordinator');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('danger', 'Sesi tidak valid. Silakan ulangi.');
        redirect('koor_master_kategori.php');
    }
    $id = (int) ($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'toggle') {
        $hasil = ubah_aktif_master('kategori', $id);
    } elseif ($aksi === 'hapus') {
        $hasil = hapus_master('kategori', $id);
    } elseif ($aksi === 'tambah') {
        $hasil = simpan_master('kategori', 0, (string) ($_POST['kode'] ?? ''), (string) ($_POST['nama'] ?? ''));
    } else {
        $hasil = ['ok' => false, 'pesan' => 'Aksi kategori tidak valid.'];
    }
    set_flash($hasil['ok'] ? 'success' : 'danger', $hasil['pesan']);
    redirect('koor_master_kategori.php');
}

$rows = ambil_master('kategori');
$judulHalaman = 'Master Kategori';
$tanpaNavbar = true;
$bodyClass = 'dashboard-layout';
require __DIR__ . '/header.php';
?>
<div class="dashboard-shell">
  <?php $koorAktif = 'master'; $koorSubAktif = 'kategori'; require __DIR__ . '/koor_sidebar.php'; ?>
  <div class="dashboard-content">
    <header class="dashboard-page-header"><h1 class="h2 mb-1">Data Master Kategori</h1><p class="mb-0">Tambah, aktifkan, nonaktifkan, atau hapus kategori aduan.</p></header>
    <main class="dashboard-main">
      <?php tampilkan_flash(); ?>
      <form method="post"       action="koor_master_kategori.php" class="row g-3 align-items-end mb-4">
        <?= csrf_input() ?>
        <input type="hidden" name="aksi" value="tambah">
        <div class="col-md-3"><label for="kode" class="form-label">Kode Kategori</label><input id="kode" name="kode" class="form-control" placeholder="KTG-04" required></div>
        <div class="col-md-6"><label for="nama" class="form-label">Nama Kategori</label><input id="nama" name="nama" class="form-control" required></div>
        <div class="col-md-3 d-grid"><button class="btn btn-tirta" type="submit">Tambah Kategori</button></div>
      </form>
      <div class="table-responsive">
        <table class="table table-bordered master-data-table align-middle">
          <thead><tr><th>Kode</th><th>Nama Kategori</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $row): ?><tr>
              <td class="fw-semibold"><?= e($row['kode']) ?></td><td><?= e($row['nama']) ?></td><td><?= $row['aktif'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
              <td class="text-end"><form method="post"               action="koor_master_kategori.php" class="d-inline"><?= csrf_input() ?><input type="hidden" name="aksi" value="toggle"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn btn-sm btn-outline-secondary me-1" type="submit"><?= $row['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#hapusKategoriModal" data-kategori-id="<?= (int) $row['id'] ?>" data-kategori-nama="<?= e($row['nama']) ?>">Hapus</button>
              </td>
            </tr><?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="4" class="text-center">Belum ada kategori.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</div>
<div class="modal fade" id="hapusKategoriModal" tabindex="-1" aria-labelledby="hapusKategoriModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="hapusKategoriModalLabel">Konfirmasi Hapus Kategori</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p>Yakin ingin menghapus kategori <strong id="namaKategoriHapus">kategori ini</strong>?</p>
        <p class="small text-muted mb-0">Jika kategori sudah digunakan pada aduan, kategori akan dinonaktifkan agar riwayat tetap terbaca.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <form method="post"         action="koor_master_kategori.php">
          <?= csrf_input() ?>
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id" id="idKategoriHapus" value="">
          <button type="submit" class="btn btn-danger">Ya, Hapus</button>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
  document.getElementById('hapusKategoriModal').addEventListener('show.bs.modal', function (event) {
    var trigger = event.relatedTarget;
    document.getElementById('idKategoriHapus').value = trigger.getAttribute('data-kategori-id');
    document.getElementById('namaKategoriHapus').textContent = trigger.getAttribute('data-kategori-nama');
  });
</script>
<?php require __DIR__ . '/footer.php'; ?>
