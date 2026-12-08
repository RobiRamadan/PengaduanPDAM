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
  <?php $petugasNavAktif = 'profil'; require __DIR__ . '/petugas_navbar.php'; ?>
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
<?php require __DIR__ . '/footer.php'; ?>
