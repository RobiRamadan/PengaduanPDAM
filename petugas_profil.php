<?php
require_once __DIR__ . '/backend.php';
require_once __DIR__ . '/tampilan.php';

require_login('petugas');
$idPetugas = (int) $_SESSION['id_pengguna'];
$profil = ambil_profil_pengguna($idPetugas);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('danger', 'Sesi tidak valid. Silakan ulangi.');
        redirect('petugas_profil.php');
    }

    $hasil = ubah_password_pengguna(
        $idPetugas,
        (string) ($_POST['password_lama'] ?? ''),
        (string) ($_POST['password_baru'] ?? '')
    );
    set_flash($hasil['ok'] ? 'success' : 'danger', $hasil['pesan']);
    redirect('petugas_profil.php');
}

$judulHalaman = 'Profil Petugas';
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
      <a class="sidebar-link" href="petugas_dashboard.php"><i class="bi bi-inbox-fill" aria-hidden="true"></i> Daftar Aduan</a>
      <a class="sidebar-link active" href="petugas_profil.php"><i class="bi bi-person-circle" aria-hidden="true"></i> Profil</a>
      <a class="sidebar-link" href="#logoutConfirmation" data-bs-toggle="modal" data-bs-target="#logoutConfirmation" aria-controls="logoutConfirmation"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar</a>
    </nav>
  </aside>
  <div class="dashboard-content">
    <header class="dashboard-page-header">
      <h1 class="h2 mb-1">Profil Petugas</h1>
      <p class="mb-0">Informasi akun dan pengaturan password.</p>
    </header>
    <main class="dashboard-main">
      <div class="main-card">
        <?php tampilkan_flash(); ?>
        <section class="profile-panel mb-4">
          <h2 class="h5 mb-3">Informasi Pribadi</h2>
          <dl class="row mb-0">
            <dt class="col-sm-3">Nama</dt><dd class="col-sm-9"><?= e($profil['nama_simulasi'] ?? '') ?></dd>
            <dt class="col-sm-3">Username</dt><dd class="col-sm-9"><?= e($profil['akun'] ?? '') ?></dd>
            <dt class="col-sm-3">Peran</dt><dd class="col-sm-9">Ketua Tim Petugas</dd>
          </dl>
        </section>

        <section class="profile-panel">
          <h2 class="h5 mb-3">Ubah Password</h2>
          <form method="post" action="petugas_profil.php" class="row g-3">
            <?= csrf_input() ?>
            <div class="col-md-6">
              <label for="passwordLama" class="form-label">Password saat ini</label>
              <input type="password" class="form-control" id="passwordLama" name="password_lama" autocomplete="current-password" required>
            </div>
            <div class="col-md-6">
              <label for="passwordBaru" class="form-label">Password baru</label>
              <input type="password" class="form-control" id="passwordBaru" name="password_baru" minlength="8" autocomplete="new-password" required>
              <div class="form-text">Minimal 8 karakter.</div>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-tirta px-4">Simpan Password</button>
            </div>
          </form>
        </section>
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
<?php require __DIR__ . '/footer.php'; ?>
