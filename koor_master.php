<?php
require_once __DIR__ . '/backend.php';
require_once __DIR__ . '/tampilan.php';
require_login('koordinator');
$judulHalaman = 'Data Master';
$tanpaNavbar = true;
$bodyClass = 'dashboard-layout';
require __DIR__ . '/header.php';
?>
<div class="dashboard-shell">
  <?php $koorAktif = 'master'; require __DIR__ . '/koor_sidebar.php'; ?>
  <div class="dashboard-content">
    <header class="dashboard-page-header">
      <h1 class="h2 mb-1">Data Master</h1>
      <p class="mb-0">Pilih data yang ingin dikelola.</p>
    </header>
    <main class="dashboard-main">
      <div class="row g-3">
        <div class="col-md-4"><a class="master-nav-card"         href="koor_master_kategori.php"><i class="bi bi-tags-fill" aria-hidden="true"></i><span>Kategori</span><i class="bi bi-arrow-right ms-auto" aria-hidden="true"></i></a></div>
        <div class="col-md-4"><a class="master-nav-card"         href="koor_master_wilayah.php"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><span>Wilayah</span><i class="bi bi-arrow-right ms-auto" aria-hidden="true"></i></a></div>
        <div class="col-md-4"><a class="master-nav-card"         href="koor_master_petugas.php"><i class="bi bi-people-fill" aria-hidden="true"></i><span>Petugas</span><i class="bi bi-arrow-right ms-auto" aria-hidden="true"></i></a></div>
      </div>
    </main>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
