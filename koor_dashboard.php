<?php
/**
 * koor_dashboard.php - Statistik Koordinator
 * - KPI periode: total aduan, aduan selesai, rata-rata durasi penyelesaian
 * - Kategori dan wilayah dengan aduan tertunda terbanyak (Diajukan & Diproses)
 * - Grafik aduan per kategori
 * - Tabel rekap per wilayah (total, tertunda, kategori, status) yang bisa diurutkan
 * - Daftar aduan yang masih diproses dalam periode
 * Semua query ada di backend.php.
 */
require_once __DIR__ . '/backend.php';
require_once __DIR__ . '/tampilan.php';
require_login('koordinator');

$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
if (!valid_tanggal($dari)) $dari = date('Y-m-01');
if (!valid_tanggal($sampai)) $sampai = date('Y-m-d');
if ($dari > $sampai) [$dari, $sampai] = [$sampai, $dari];

$kategoriLengkap = ambil_kategori_lengkap();
$wilayahList = ambil_master('wilayah');
$statusFilter = in_array($_GET['status'] ?? '', STATUS_LIST, true) ? $_GET['status'] : '';
$filter = [
    'kategori' => (int) ($_GET['kategori'] ?? 0),
    'wilayah' => (int) ($_GET['wilayah'] ?? 0),
    'status' => $statusFilter,
];

$kpi = laporan_kpi($dari, $sampai, $filter);
$rekap = rekap_wilayah_lengkap($dari, $sampai, $kategoriLengkap, $filter);
$tertundaKategori = tertunda_terbanyak('kategori', $dari, $sampai, $filter);
$tertundaWilayah = tertunda_terbanyak('wilayah', $dari, $sampai, $filter);
$daftarDiproses = daftar_aduan_diproses($dari, $sampai, $filter);

$maksTertunda = 0;
foreach ($rekap['baris'] as $b) {
    $maksTertunda = max($maksTertunda, $b['tertunda']);
}

$chartLabel = array_column($kategoriLengkap, 'nama');
$chartJumlah = array_map(
    static fn($k) => $rekap['total']['kategori'][(int) $k['id_kategori']],
    $kategoriLengkap
);
$chartWilayahLabel = array_column($rekap['baris'], 'nama');
$chartWilayahJumlah = array_column($rekap['baris'], 'total');
$chartStatusLabel = STATUS_LIST;
$chartStatusJumlah = array_map(
    static fn($status) => $rekap['total']['status'][$status],
    STATUS_LIST
);
$flagJson = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

$judulHalaman = 'Statistik Koordinator';
$tanpaNavbar = true;
$bodyClass = 'dashboard-layout';
require __DIR__ . '/header.php';
?>
    <style>
    /* Rapikan header tabel rekap */
    #tabelRekap thead th {
      vertical-align: middle;
      white-space: normal;
      padding-right: 28px !important; /* ruang untuk ikon sortir */
      min-width: 90px;
    }
    #tabelRekap thead tr:first-child th[rowspan] {
      vertical-align: bottom;
    }
    #tabelRekap thead tr:first-child th[colspan] {
      text-align: center;
      border-bottom: 1px solid #dee2e6;
      padding-right: 12px !important; /* judul kelompok tidak punya ikon sortir */
    }
    #tabelRekap td:first-child {
      min-width: 130px;
      white-space: nowrap;
    }
    #tabelRekap {
      border-collapse: collapse;
    }
    #tabelRekap > :not(caption) > * > * {
      border: 1px solid #d6dee5;
    }
    #tabelRekap th,
    #tabelRekap td {
      text-align: center;
    }

    .print-report-heading {
      display: none;
    }

    .print-signature {
      display: none;
    }

    @media print {
      @page {
        size: A4 landscape;
        margin: 10mm;
      }

      body {
        background: #fff !important;
        color: #000 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }

      html, body, .dashboard-layout, .dashboard-shell, .dashboard-content,
      .dashboard-main, #printReport, #printReport .chart-box {
        background: #fff !important;
      }

      .tirta-topnav, .no-print, .footer-text { display: none !important; }

      .dashboard-shell > :not(.dashboard-content),
      .dashboard-content > :not(.dashboard-main),
      .dashboard-main > :not(#printReport) {
        display: none !important;
      }

      .print-report-heading {
        position: relative;
        display: flex;
        min-height: 68px;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
        padding: 0 64px 12px;
        border-bottom: 2px solid #0f3a57;
        text-align: center;
      }

      .print-report-heading img {
        position: absolute;
        top: 0;
        left: 0;
        width: 54px;
        height: 54px;
        object-fit: contain;
      }

      .print-report-heading h1 {
        margin: 0 0 4px;
        color: #0f3a57 !important;
        font-size: 19pt;
        font-weight: 700;
        line-height: 1.15;
      }

      .print-report-period {
        margin: 0;
        color: #405466 !important;
        font-size: 10pt;
      }

      .print-signature {
        display: block;
        width: 220px;
        margin: 40px 0 0 auto;
        color: #111;
        text-align: center;
        page-break-inside: avoid;
        break-inside: avoid;
      }

      .print-signature-role,
      .print-signature-name {
        margin: 0;
        font-size: 10pt;
      }

      .print-signature-space {
        height: 54px;
      }

      .print-signature-name {
        border-top: 1px solid #111;
        padding-top: 5px;
        font-weight: 600;
      }

      .dashboard-content, .dashboard-main, main {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
      }

      /* Penyebab utama terpotong: wrapper tabel memotong isi yang melebihi lebar */
      .table-responsive {
        overflow: visible !important;
        width: 100% !important;
      }

      #tabelRekap {
        width: 100% !important;
        font-size: 8pt;
      }
      #tabelRekap th,
      #tabelRekap td {
        background: #fff !important;
        padding: 3px 4px !important;
        white-space: normal !important;
        min-width: 0 !important;
        word-break: break-word;
      }
      #tabelRekap thead th {
        padding-right: 4px !important;
      }
      #tabelRekap th.sorting,
      #tabelRekap th.sorting_asc,
      #tabelRekap th.sorting_desc {
        background-image: none !important;
      }

      .kpi-card, .rekap-box, .chart-box, .dashboard-stat-card {
        box-shadow: none !important;
        border: 1px solid #ccc !important;
        break-inside: avoid;
      }

      .dashboard-chart-canvas {
        height: 200px !important;
      }

      .table-warning, tr.table-warning td {
        background: #fff !important;
      }
    }
</style>

<div class="dashboard-shell">
  <?php $koorAktif = 'stats'; require __DIR__ . '/koor_sidebar.php'; ?>
  <div class="dashboard-content">
    <header class="dashboard-page-header">
      <h1 class="h2 mb-1">Ringkasan Statistik Aduan</h1>
      <p class="mb-0">Pantau kinerja layanan air bersih berdasarkan periode yang dipilih.</p>
    </header>
    <main class="dashboard-main">
      <?php tampilkan_flash(); ?>

      <div class="card bg-white border-0 shadow-sm p-3 mb-4 no-print">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="fw-bold mb-0">
            <button class="btn btn-link p-0 text-body text-decoration-none fw-bold collapsed" type="button"
                    data-bs-toggle="collapse" data-bs-target="#collapseFilterStatistik"
                    aria-expanded="false" aria-controls="collapseFilterStatistik">
              <i class="bi bi-funnel" aria-hidden="true"></i> Pencarian &amp; Filter
            </button>
          </h6>
          <button type="button" class="btn btn-outline-secondary" onclick="window.print()">Cetak Laporan</button>
        </div>
        <div class="collapse" id="collapseFilterStatistik">
          <form method="get" action="koor_dashboard.php" id="filterStatistik">
        <div class="row g-2 align-items-end">
          <div class="col-md-2">
            <label for="dari" class="form-label small">Dari Tanggal</label>
            <input type="date" class="form-control" id="dari" name="dari" value="<?= e($dari) ?>">
          </div>
          <div class="col-md-2">
            <label for="sampai" class="form-label small">Sampai Tanggal</label>
            <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($sampai) ?>">
          </div>
          <div class="col-md-2">
            <label for="filterKategori" class="form-label small">Kategori</label>
            <select class="form-select" id="filterKategori" name="kategori">
              <option value="0">Semua Kategori</option>
              <?php foreach ($kategoriLengkap as $kategori): ?>
                <option value="<?= (int) $kategori['id_kategori'] ?>" <?= $filter['kategori'] === (int) $kategori['id_kategori'] ? 'selected' : '' ?>>
                  <?= e($kategori['nama']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label for="filterWilayah" class="form-label small">Wilayah</label>
            <select class="form-select" id="filterWilayah" name="wilayah">
              <option value="0">Semua Wilayah</option>
              <?php foreach ($wilayahList as $wilayah): ?>
                <option value="<?= (int) $wilayah['id'] ?>" <?= $filter['wilayah'] === (int) $wilayah['id'] ? 'selected' : '' ?>>
                  <?= e($wilayah['nama']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label for="filterStatus" class="form-label small">Status</label>
            <select class="form-select" id="filterStatus" name="status">
              <option value="">Semua Status</option>
              <?php foreach (STATUS_LIST as $status): ?>
                <option value="<?= e($status) ?>" <?= $filter['status'] === $status ? 'selected' : '' ?>>
                  <?= e($status) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="d-flex justify-content-start gap-2 mt-2">
          <a href="koor_dashboard.php" class="btn btn-outline-secondary">Reset</a>
          <button type="submit" class="btn btn-tirta">Tampilkan Statistik</button>
        </div>
          </form>
        </div>
      </div>

      <p class="small text-muted-tirta mb-4">
        Statistik berdasarkan aduan masuk pada <?= e(date('d M Y', strtotime($dari))) ?> sampai <?= e(date('d M Y', strtotime($sampai))) ?> dan filter yang dipilih.
      </p>

      <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="kpi-card dashboard-stat-card">
          <div class="label-small mb-2">Total Aduan</div>
          <div class="kpi-number"><?= (int) $kpi['total'] ?></div>
        </div></div>
        <div class="col-md-4"><div class="kpi-card dashboard-stat-card">
          <div class="label-small mb-2">Aduan Selesai</div>
          <div class="kpi-number"><?= (int) $kpi['selesai'] ?></div>
        </div></div>
        <div class="col-md-4"><div class="kpi-card dashboard-stat-card">
          <div class="label-small mb-2">Rata-rata Durasi Penyelesaian</div>
          <div class="kpi-number"><?= e(format_durasi($kpi['rata_durasi'])) ?></div>
          <div class="small text-muted-tirta mt-2">Dihitung dari aduan selesai</div>
        </div></div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-6"><div class="kpi-card dashboard-stat-card">
          <div class="label-small mb-2">Kategori Tertunda Terbanyak</div>
          <div class="kpi-number"><?= e($tertundaKategori['nama'] ?? '-') ?></div>
          <div class="small text-muted-tirta mt-2">
            <?= $tertundaKategori ? (int) $tertundaKategori['jumlah'] . ' aduan' : 'Tidak ada aduan tertunda' ?>
            (Diajukan dan Diproses saat ini)
          </div>
        </div></div>
        <div class="col-md-6"><div class="kpi-card dashboard-stat-card">
          <div class="label-small mb-2">Wilayah Tertunda Terbanyak</div>
          <div class="kpi-number"><?= e($tertundaWilayah['nama'] ?? '-') ?></div>
          <div class="small text-muted-tirta mt-2">
            <?= $tertundaWilayah ? (int) $tertundaWilayah['jumlah'] . ' aduan' : 'Tidak ada aduan tertunda' ?>
            (Diajukan dan Diproses saat ini)
          </div>
        </div></div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-lg-6">
          <div class="chart-box dashboard-chart-box h-100">
            <h2 class="h6 fw-bold mb-3">Aduan per Kategori</h2>
            <div class="dashboard-chart-canvas"><canvas id="chartKategori"></canvas></div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="chart-box dashboard-chart-box h-100">
            <h2 class="h6 fw-bold mb-3">Aduan per Status</h2>
            <div class="dashboard-chart-canvas"><canvas id="chartStatus"></canvas></div>
          </div>
        </div>
      </div>

      <div class="chart-box dashboard-chart-box mb-4">
        <h2 class="h6 fw-bold mb-3">Jumlah Aduan per Wilayah</h2>
        <div class="dashboard-chart-canvas"><canvas id="chartWilayah"></canvas></div>
      </div>

      <div id="printReport">
        <header class="print-report-heading">
          <img src="Images/logoair.jpg" alt="Logo layanan air bersih">
          <div>
            <h1>Laporan Pengaduan Layanan Air Bersih</h1>
            <p class="print-report-period">
              Periode <?= e(date('d/m/Y', strtotime($dari))) ?> sampai <?= e(date('d/m/Y', strtotime($sampai))) ?>
            </p>
          </div>
        </header>
        <div class="chart-box mb-4">
          <h2 class="h6 fw-bold mb-2">Rincian Aduan</h2>
          <p class="small text-muted-tirta mb-3 no-print">
            Klik judul kolom untuk mengurutkan. Wilayah dengan jumlah tertunda tertinggi disorot.
          </p>
          <div class="table-responsive">
            <table id="tabelRekap" class="table tirta-table align-middle mb-0 w-100">
              <thead>
                <tr>
                  <th rowspan="2">Wilayah</th>
                  <th rowspan="2">Total Aduan</th>
                  <th rowspan="2">Tertunda</th>
                  <th colspan="<?= count($kategoriLengkap) ?>">Kategori</th>
                  <th colspan="<?= count(STATUS_LIST) ?>">Status</th>
                </tr>
                <tr>
                  <?php foreach ($kategoriLengkap as $k): ?>
                    <th><?= e($k['nama']) ?></th>
                  <?php endforeach; ?>
                  <?php foreach (STATUS_LIST as $s): ?>
                    <th><?= e($s) ?></th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rekap['baris'] as $b): ?>
                  <tr class="<?= ($b['tertunda'] > 0 && $b['tertunda'] === $maksTertunda) ? 'table-warning' : '' ?>">
                    <td class="fw-semibold"><?= e($b['nama']) ?><?= $b['aktif'] ? '' : ' <span class="text-muted small">(nonaktif)</span>' ?></td>
                    <td><?= $b['total'] ?></td>
                    <td><?= $b['tertunda'] ?></td>
                    <?php foreach ($kategoriLengkap as $k): ?>
                      <td><?= $b['kategori'][(int) $k['id_kategori']] ?></td>
                    <?php endforeach; ?>
                    <?php foreach (STATUS_LIST as $s): ?>
                      <td><?= $b['status'][$s] ?></td>
                    <?php endforeach; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr class="fw-bold">
                  <td>Total</td>
                  <td><?= $rekap['total']['total'] ?></td>
                  <td><?= $rekap['total']['tertunda'] ?></td>
                  <?php foreach ($kategoriLengkap as $k): ?>
                    <td><?= $rekap['total']['kategori'][(int) $k['id_kategori']] ?></td>
                  <?php endforeach; ?>
                  <?php foreach (STATUS_LIST as $s): ?>
                    <td><?= $rekap['total']['status'][$s] ?></td>
                  <?php endforeach; ?>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
        <div class="print-signature">
          <p class="print-signature-role">Koordinator</p>
          <div class="print-signature-space" aria-hidden="true"></div>
          <p class="print-signature-name"><?= e($_SESSION['nama_simulasi'] ?? 'Koordinator') ?></p>
        </div>
      </div>

      <div class="chart-box mb-4">
        <h2 class="h6 fw-bold mb-3">Aduan Masih Diproses</h2>
        <?php if (!$daftarDiproses): ?>
          <div class="riwayat-box text-center text-secondary">Tidak ada aduan yang sedang diproses pada periode ini.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table tirta-table align-middle mb-0">
              <thead>
                <tr>
                  <th>Nomor Aduan</th>
                  <th>Kategori</th>
                  <th>Wilayah</th>
                  <th>Petugas</th>
                  <th>Waktu Masuk</th>
                  <th>Lama Berjalan</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarDiproses as $a):
                  $lama = (int) floor((time() - strtotime($a['waktu_masuk'])) / 86400);
                ?>
                  <tr>
                    <td class="fw-semibold"><?= e($a['nomor_aduan']) ?></td>
                    <td><?= e($a['kategori']) ?></td>
                    <td><?= e($a['wilayah']) ?></td>
                    <td><?= e($a['petugas'] ?? 'Belum ditugaskan') ?></td>
                    <td><?= e(format_waktu($a['waktu_masuk'])) ?></td>
                    <td><?= $lama ?> hari</td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </main>
  </div>
</div>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  const pieCountLabels = {
    id: 'pieCountLabels',
    afterDatasetsDraw(chart) {
      const dataset = chart.data.datasets[0];
      const arcs = chart.getDatasetMeta(0).data;
      const { ctx } = chart;

      ctx.save();
      ctx.font = '600 12px sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';

      arcs.forEach((arc, index) => {
        const value = Number(dataset.data[index]);
        if (value <= 0) return;

        const { x, y, startAngle, endAngle, innerRadius, outerRadius } = arc.getProps(
          ['x', 'y', 'startAngle', 'endAngle', 'innerRadius', 'outerRadius'],
          true
        );
        if (endAngle - startAngle < 0.28) return;

        const angle = (startAngle + endAngle) / 2;
        const radius = (innerRadius + outerRadius) / 2;
        const labelX = x + Math.cos(angle) * radius;
        const labelY = y + Math.sin(angle) * radius;
        ctx.lineWidth = 3;
        ctx.strokeStyle = 'rgba(0, 0, 0, 0.4)';
        ctx.strokeText(String(value), labelX, labelY);
        ctx.fillStyle = '#ffffff';
        ctx.fillText(String(value), labelX, labelY);
      });

      ctx.restore();
    }
  };

  const pieLegendLabels = {
    usePointStyle: true,
    boxWidth: 8,
    padding: 12,
    generateLabels(chart) {
      return Chart.overrides.pie.plugins.legend.labels.generateLabels(chart).map((item) => ({
        ...item,
        text: `${item.text}: ${chart.data.datasets[0].data[item.index]}`
      }));
    }
  };

  $(function () {
    $('#tabelRekap').DataTable({
      paging: false,
      searching: false,
      info: false,
      order: [[1, 'desc']],
      language: { emptyTable: 'Belum ada data pada periode ini.' }
    });
  });

  new Chart(document.getElementById('chartKategori'), {
    type: 'pie',
    data: {
      labels: <?= json_encode($chartLabel, $flagJson) ?>,
      datasets: [{
        data: <?= json_encode($chartJumlah, $flagJson) ?>,
        backgroundColor: (context) => {
          const colors = ['#176b87', '#d28a28', '#3b8758', '#b7504c', '#765a9e', '#388e91'];
          return colors[context.dataIndex % colors.length];
        },
        borderColor: '#ffffff',
        borderWidth: 3,
        hoverOffset: 5
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom', labels: pieLegendLabels },
        tooltip: { callbacks: { label: (context) => ` ${context.label}: ${context.parsed} aduan` } }
      }
    },
    plugins: [pieCountLabels]
  });

  new Chart(document.getElementById('chartWilayah'), {
    type: 'bar',
    data: {
      labels: <?= json_encode($chartWilayahLabel, $flagJson) ?>,
      datasets: [{
        label: 'Jumlah Aduan',
        data: <?= json_encode($chartWilayahJumlah, $flagJson) ?>,
        backgroundColor: '#0b7fab',
        borderRadius: 6,
        maxBarThickness: 44
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: (context) => `${context.parsed.y} aduan` } }
      },
      scales: {
        x: { ticks: { autoSkip: false, maxRotation: 45, minRotation: 0 } },
        y: { beginAtZero: true, ticks: { precision: 0 } }
      }
    }
  });

  new Chart(document.getElementById('chartStatus'), {
    type: 'pie',
    data: {
      labels: <?= json_encode($chartStatusLabel, $flagJson) ?>,
      datasets: [{
        data: <?= json_encode($chartStatusJumlah, $flagJson) ?>,
        backgroundColor: ['#2674ad', '#e5a43a', '#43a047', '#d95d5d'],
        borderColor: '#ffffff',
        borderWidth: 4,
        hoverOffset: 5
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom', labels: pieLegendLabels },
        tooltip: { callbacks: { label: (context) => ` ${context.label}: ${context.parsed} aduan` } }
      }
    },
    plugins: [pieCountLabels]
  });
</script>
<?php require __DIR__ . '/footer.php'; ?>
