<?php
/**
 * footer.php
 * Footer dan penutup halaman. Set $tanpaFooter = true sebelum include untuk menyembunyikan footer.
 */
$tanpaFooter = $tanpaFooter ?? false;
?>

<?php if (!$tanpaFooter): ?>
  <footer class="footer-text text-center py-3">
    © 2026 Sistem Pengaduan Layanan Air Bersih Masyarakat Kota Palembang (Simulasi Perumda Tirta Musi)
  </footer>
<?php endif; ?>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Tutup floating menu sidebar mobile saat klik di luar area sidebar
  document.addEventListener('click', function (e) {
    if (window.innerWidth > 768) return;
    var sidebar = document.querySelector('.dashboard-sidebar');
    var nav = sidebar ? sidebar.querySelector('.sidebar-nav.show') : null;
    if (nav && !sidebar.contains(e.target) && window.bootstrap) {
      bootstrap.Collapse.getOrCreateInstance(nav).hide();
    }
  });
</script>
</body>
</html>
