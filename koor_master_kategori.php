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
    $hasil = $aksi === 'toggle'
        ? ubah_aktif_master('kategori', $id)
        : ($aksi === 'hapus'
        ? hapus_master('kategori', $id)
        : simpan_master('kategori', $id, (string) ($_POST['kode'] ?? ''), (string) ($_POST['nama'] ?? '')));
    set_flash($hasil['ok'] ? 'success' : 'danger', $hasil['pesan']);
    redirect('koor_master_kategori.php');
}

$edit = isset($_GET['ubah']) ? ambil_master_satu('kategori', (int) $_GET['ubah']) : null;
$rows = ambil_master('kategori');
$judulHalaman = 'Master Kategori';
$tanpaNavbar = true;
$bodyClass = 'dashboard-layout';
require __DIR__ . '/header.php';
?>
<div class="dashboard-shell">
  <?php $koorAktif = 'master'; $koorSubAktif = 'kategori'; require __DIR__ . '/koor_sidebar.php'; ?>
  <div class="dashboard-content">
    <header class="dashboard-page-header"><h1 class="h2 mb-1">Data Master Kategori</h1><p class="mb-0">Tambah, ubah, atau hapus kategori aduan.</p></header>
    <main class="dashboard-main">
      <?php tampilkan_flash(); ?>
      <form method="post" action="koor_master_kategori.php" class="row g-3 align-items-end mb-4">
        <?= csrf_input() ?>
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
        <input type="hidden" name="aksi" value="simpan">
        <div class="col-md-3"><label for="kode" class="form-label">Kode Kategori</label><input id="kode" name="kode" class="form-control" value="<?= e($edit['kode'] ?? '') ?>" placeholder="KTG-04" required <?= $edit ? 'readonly' : '' ?>></div>
        <div class="col-md-6"><label for="nama" class="form-label">Nama Kategori</label><input id="nama" name="nama" class="form-control" value="<?= e($edit['nama'] ?? '') ?>" required></div>
        <div class="col-md-3 d-flex gap-2"><button class="btn btn-tirta flex-fill" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button><?php if ($edit): ?><a class="btn btn-outline-secondary" href="koor_master_kategori.php">Batal</a><?php endif; ?></div>
      </form>
      <div class="table-responsive">
        <table class="table table-bordered master-data-table align-middle">
          <thead><tr><th>Kode</th><th>Nama Kategori</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $row): ?><tr>
              <td class="fw-semibold"><?= e($row['kode']) ?></td><td><?= e($row['nama']) ?></td><td><?= $row['aktif'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
              <td class="text-end"><a class="btn btn-sm btn-outline-primary me-1" href="koor_master_kategori.php?ubah=<?= (int) $row['id'] ?>">Ubah</a><form method="post" action="koor_master_kategori.php" class="d-inline"><?= csrf_input() ?><input type="hidden" name="aksi" value="toggle"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn btn-sm btn-outline-secondary me-1" type="submit"><?= $row['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                <form method="post" action="koor_master_kategori.php" class="d-inline" onsubmit="return confirm('Hapus kategori ini? Jika sudah dipakai aduan, data hanya dinonaktifkan.');">
                  <?= csrf_input() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                </form>
              </td>
            </tr><?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="4" class="text-center">Belum ada kategori.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
