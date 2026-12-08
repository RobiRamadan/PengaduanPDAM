<?php
/**
 * koor_sidebar.php - Navigasi atas untuk halaman koordinator.
 */
$koorAktif = $koorAktif ?? 'stats';
$koorSubAktif = $koorSubAktif ?? '';
$masterAktif = $koorAktif === 'master';
?>
<nav class="navbar navbar-expand-lg navbar-dark fixed-top tirta-topnav" aria-label="Navigasi Koordinator">
  <div class="container-fluid px-3 px-lg-4">
    <a class="navbar-brand" href="koor_dashboard.php" aria-label="Beranda Koordinator">
      <img src="Images/Logo-PDAM-Tirta-Musi.png" alt="Logo Tirta Musi">
      <span>Monitoring &amp; Penugasan Aduan</span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#koorNavbar"
            aria-controls="koorNavbar" aria-expanded="false" aria-label="Buka menu navigasi">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="koorNavbar">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
        <li class="nav-item">
          <a class="nav-link <?= $koorAktif === 'stats' ? 'active' : '' ?>" href="koor_dashboard.php">
            <i class="bi bi-bar-chart-line-fill" aria-hidden="true"></i> Statistik
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $koorAktif === 'penugasan' ? 'active' : '' ?>" href="koor_penugasan.php">
            <i class="bi bi-clipboard-check-fill" aria-hidden="true"></i> Aduan &amp; Penugasan
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle <?= $masterAktif ? 'active' : '' ?>" href="#" role="button"
             data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-database-fill-gear" aria-hidden="true"></i> Data Master
          </a>
          <ul class="dropdown-menu dropdown-menu-end shadow">
            <li><a class="dropdown-item <?= $koorSubAktif === 'kategori' ? 'active' : '' ?>" href="koor_master_kategori.php">
              <i class="bi bi-tags-fill" aria-hidden="true"></i> Kategori</a></li>
            <li><a class="dropdown-item <?= $koorSubAktif === 'wilayah' ? 'active' : '' ?>" href="koor_master_wilayah.php">
              <i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Wilayah</a></li>
            <li><a class="dropdown-item <?= $koorSubAktif === 'petugas' ? 'active' : '' ?>" href="koor_master_petugas.php">
              <i class="bi bi-people-fill" aria-hidden="true"></i> Petugas</a></li>
          </ul>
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
