<?php
$petugasNavAktif = $petugasNavAktif ?? 'aduan';
?>
<nav class="navbar navbar-expand-lg navbar-dark fixed-top tirta-topnav" aria-label="Navigasi Petugas">
  <div class="container-fluid px-3 px-lg-4">
    <a class="navbar-brand"     href="petugas_dashboard.php" aria-label="Beranda Petugas">
      <img src="Images/Logo-PDAM-Tirta-Musi.png" alt="Logo Tirta Musi">
      <span>Pengaduan Layanan Air Bersih</span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#petugasNavbar"
            aria-controls="petugasNavbar" aria-expanded="false" aria-label="Buka menu navigasi">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="petugasNavbar">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
        <li class="nav-item">
          <a class="nav-link <?= $petugasNavAktif === 'aduan' ? 'active' : '' ?>" href="petugas_dashboard.php">
            <i class="bi bi-inbox-fill" aria-hidden="true"></i> Daftar Aduan
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $petugasNavAktif === 'profil' ? 'active' : '' ?>"           href="petugas_profil.php">
            <i class="bi bi-person-circle" aria-hidden="true"></i> Profil
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="#logoutConfirmation" data-bs-toggle="modal" data-bs-target="#logoutConfirmation">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>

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
