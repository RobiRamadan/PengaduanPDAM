<?php
/**
 * header.php
 * Bagian <head> dan navbar. Atur variabel ini sebelum include:
 *   $judulHalaman (wajib)   - judul tab browser
 *   $tanpaNavbar  (opsional) - true untuk halaman login
 *   $bodyClass    (opsional)
 */
$judulHalaman = $judulHalaman ?? 'Tirta Musi';
$tanpaNavbar  = $tanpaNavbar ?? false;
$bodyClass    = $bodyClass ?? '';
$logoutIconOnly = $logoutIconOnly ?? false;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($judulHalaman) ?> - Tirta Musi</title>

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Style aplikasi -->
  <link rel="stylesheet" href="style.css">
</head>
<body class="<?= e($bodyClass) ?>">

<?php if (!$tanpaNavbar): ?>
  <nav class="navbar navbar-expand-lg <?= $bodyClass === 'warga-dashboard-layout' ? 'navbar-dark' : '' ?> tirta-navbar">
    <div class="container-fluid px-4">
      <a class="navbar-brand d-flex align-items-center gap-2 p-0" href="<?= e(halaman_dashboard($_SESSION['peran'] ?? '')) ?>">
        <img src="Images/Logo-PDAM-Tirta-Musi.png" alt="Logo Tirta Musi" class="navbar-logo">
        <span class="navbar-title">Pengaduan Tirta Musi</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#wargaNavbar"
              aria-controls="wargaNavbar" aria-expanded="false" aria-label="Buka menu navigasi">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse justify-content-end" id="wargaNavbar">
        <?php if ($logoutIconOnly): ?>
          <a href="#logoutConfirmation" data-bs-toggle="modal" data-bs-target="#logoutConfirmation" class="btn fw-semibold navbar-logout-link" aria-label="Keluar" title="Keluar">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar
          </a>
        <?php else: ?>
          <a href="#logoutConfirmation" data-bs-toggle="modal" data-bs-target="#logoutConfirmation" class="btn fw-semibold px-4 navbar-logout-link">Keluar</a>
        <?php endif; ?>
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
<?php endif; ?>
