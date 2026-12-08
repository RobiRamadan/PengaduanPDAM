<?php
/**
 * login.php
 * Halaman masuk. Autentikasi dilakukan oleh login_pengguna() di backend.php.
 *  - Warga : akun = ID Rekening PDAM
 *  - Staf  : akun = username
 */
require_once __DIR__ . '/backend.php';
require_once __DIR__ . '/tampilan.php';

// Sudah masuk? Langsung ke dashboard
if (!empty($_SESSION['id_pengguna'])) {
    redirect(halaman_dashboard($_SESSION['peran']));
}

$error = '';
$akunInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $akunInput = trim($_POST['akun'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($akunInput === '' || $password === '') {
        $error = 'ID pelanggan/username dan password wajib diisi.';
    } else {
        $user = login_pengguna($akunInput, $password);

        if ($user) {
            redirect(halaman_dashboard($user['peran']));
        }

        $error = 'ID pelanggan/username atau password salah.';
    }
}

$judulHalaman = 'Masuk';
$tanpaNavbar = true;
$tanpaFooter = true;
require __DIR__ . '/header.php';
?>

<div class="login-page d-flex align-items-center justify-content-center p-3">
  <div class="login-card">

    <div class="logo-circle">
      <img src="./Images/Logo-PDAM-Tirta-Musi.png" alt="Logo Tirta Musi">
    </div>

    <div class="text-center mb-4">
      <h1 class="login-title mb-1">Masuk</h1>
      <p class="login-subtitle mb-0"></p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger py-2"><?= e($error) ?></div>
    <?php endif; ?>

    <?php tampilkan_flash(); ?>

    <form method="post" action="login.php">
      <div class="mb-3">
        <label for="akun" class="form-label">ID atau Nomor PDAM</label>
        <input type="text" class="form-control" id="akun" name="akun"
               value="<?= e($akunInput) ?>" placeholder="Masukkan ID atau No PDAM" required>
      </div>

      <div class="mb-4">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" id="password" name="password"
               placeholder="Masukkan password" required>
      </div>

      <div class="d-grid mb-3">
        <button type="submit" class="btn btn-tirta">Masuk Sekarang</button>
      </div>
    </form>

  </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
