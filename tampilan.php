<?php
/**
 * tampilan.php
 * ============================================================
 * Fungsi bantu TAMPILAN (HTML). Tidak berisi query database;
 * semua data diambil dari backend.php.
 * ============================================================
 */

/** Escape teks sebelum dicetak ke HTML (mencegah XSS). */
function e($nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

/** Input token CSRF untuk form POST. */
function csrf_input(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** 'block' jika tab ini aktif, 'none' jika tidak. */
function tampil_tab(string $tabAktif, string $idTab): string
{
    return $tabAktif === $idTab ? 'block' : 'none';
}

/** "28 November 2026, 14:30 WIB" */
function format_waktu(?string $datetime): string
{
    if (!$datetime) {
        return '-';
    }

    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($datetime);

    return date('j', $t) . ' ' . $bulan[(int) date('n', $t) - 1] . ' ' . date('Y, H:i', $t) . ' WIB';
}

/** Rata-rata durasi: 2.0 menjadi "2 Hari", 3.5 menjadi "3.5 Hari". */
function format_durasi(?float $nilai): string
{
    if ($nilai === null) {
        return '-';
    }

    $teks = rtrim(rtrim(number_format($nilai, 1, '.', ''), '0'), '.');

    return $teks . ' Hari';
}

function badge_class(string $status): string
{
    $peta = [
        'Diajukan' => 'badge-diajukan',
        'Diproses' => 'badge-diproses',
        'Ditolak'  => 'badge-ditolak',
        'Selesai'  => 'badge-selesai',
    ];

    return $peta[$status] ?? 'badge-diajukan';
}

/** Menampilkan flash message sebagai alert Bootstrap. */
function tampilkan_flash(): void
{
    $flash = ambil_flash();
    if (!$flash) {
        return;
    }

    echo '<div class="alert alert-' . e($flash['tipe']) . ' alert-dismissible fade show" role="alert">'
        . e($flash['pesan'])
        . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>'
        . '</div>';
}

/** Kotak riwayat status dan tindak lanjut. Tidak mencetak apa pun jika kosong. */
function render_riwayat(array $tindakLanjut): void
{
    if (!$tindakLanjut) {
        return;
    }

    echo '<div class="riwayat-box mb-3"><h6 class="fw-bold mb-3">Riwayat Status dan Tindak Lanjut</h6>';

    foreach ($tindakLanjut as $t) {
        echo '<div class="riwayat-item">'
            . '<div class="fw-bold small">' . e(format_waktu($t['waktu'])) . ' | Status: ' . e($t['status']) . '</div>'
            . '<div class="small text-secondary">(Dicatat oleh: ' . e($t['oleh']) . ')</div>'
            . '<p class="mb-0 mt-1">' . e($t['catatan']) . '</p>'
            . '</div>';
    }

    echo '</div>';
}

/**
 * Form dan tabel data master (wilayah atau kategori).
 * $rows berasal dari ambil_master(), $edit dari ambil_master_satu() (null jika tidak sedang diubah).
 */
function render_master(string $jenis, string $judul, array $rows, ?array $edit): void
{
    $labelKode = $jenis === 'wilayah' ? 'Kode Wilayah' : 'Kode Kategori';
    $labelNama = $jenis === 'wilayah' ? 'Nama Wilayah' : 'Nama Kategori';
    $contohKode = $jenis === 'wilayah' ? 'WLY-05' : 'KTG-04';
    ?>
    <h5 class="section-title mb-3"><?= e($judul) ?></h5>

    <form method="post" action="koordinator_dashboard.php" class="row g-2 align-items-end mb-3">
      <?= csrf_input() ?>
      <input type="hidden" name="aksi" value="simpan_<?= e($jenis) ?>">
      <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">

      <div class="col-md-4">
        <label class="form-label small"><?= e($labelKode) ?></label>
        <input type="text" name="kode" class="form-control" required
               value="<?= e($edit['kode'] ?? '') ?>" placeholder="Contoh: <?= e($contohKode) ?>"
               <?= $edit ? 'readonly' : '' ?>>
      </div>
      <div class="col-md-5">
        <label class="form-label small"><?= e($labelNama) ?></label>
        <input type="text" name="nama" class="form-control" required
               value="<?= e($edit['nama'] ?? '') ?>" placeholder="<?= e($labelNama) ?>">
      </div>
      <div class="col-md-3 d-grid gap-2">
        <button type="submit" class="btn btn-tirta"><?= $edit ? 'Simpan Perubahan' : 'Tambah' ?></button>
        <?php if ($edit): ?>
          <a href="koordinator_dashboard.php?tab=master&amp;sub=<?= e($jenis) ?>" class="btn btn-outline-secondary btn-sm">Batal</a>
        <?php endif; ?>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table tirta-table align-middle mb-0">
        <thead>
          <tr>
            <th style="width: 25%;">Kode</th>
            <th>Nama</th>
            <th class="text-end" style="width: 28%;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="fw-semibold"><?= e($r['kode']) ?></td>
              <td><?= e($r['nama']) ?></td>
              <td class="text-end">
                <a href="koordinator_dashboard.php?tab=master&amp;sub=<?= e($jenis) ?>&amp;ubah_<?= e($jenis) ?>=<?= (int) $r['id'] ?>"
                   class="btn btn-sm btn-outline-primary me-1">Ubah</a>
                <form method="post" action="koordinator_dashboard.php" class="d-inline"
                      onsubmit="return confirm('Hapus data ini?');">
                  <?= csrf_input() ?>
                  <input type="hidden" name="aksi" value="hapus_<?= e($jenis) ?>">
                  <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
}
