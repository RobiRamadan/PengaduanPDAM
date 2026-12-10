<?php
/**
 * backend.php
 * ============================================================
 * SEMUA query CRUD dan logika bisnis aplikasi layanan pengaduan ada di file ini.
 * Halaman (login.php, index.php, petugas_dashboard.php, koor_dashboard.php)
 * hanya memanggil fungsi di sini dan menampilkan hasilnya.
 *
 * DAFTAR BAGIAN
 *   1. Konstanta
 *   2. Sesi, CSRF, flash message, dan akses per peran
 *   3. Autentikasi (login & logout)
 *   4. Warga        : data pelanggan, ajukan aduan, cek akses aduan
 *   5. Petugas      : daftar tugas, ubah status (dengan validasi transisi)
 *   6. Koordinator  : indikator tertunda, penugasan petugas
 *   7. Laporan      : KPI, rekap per kategori/wilayah/status, aduan diproses
 *   8. Data master  : CRUD wilayah dan kategori
 *   9. Fungsi bersama: pencarian aduan, filter, riwayat tindak lanjut, nomor aduan
 * ============================================================
 */

require_once __DIR__ . '/koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* =====================================================
   1. KONSTANTA
   ===================================================== */

const STATUS_LIST = ['Diajukan', 'Diproses', 'Selesai', 'Ditolak'];

// Perubahan status yang diizinkan untuk petugas
const TRANSISI_STATUS = [
    'Diajukan' => ['Diproses', 'Ditolak'],
    'Diproses' => ['Selesai'],
];

const PILIHAN_STATUS_PETUGAS = [
    'Diajukan' => ['Diproses', 'Selesai', 'Ditolak'],
    'Diproses' => ['Selesai', 'Ditolak'],
];

// Konfigurasi tabel data master
const MASTER = [
    'wilayah'  => ['tabel' => 'wilayah',  'kolom' => 'id_wilayah',  'label' => 'Wilayah'],
    'kategori' => ['tabel' => 'kategori', 'kolom' => 'id_kategori', 'label' => 'Kategori'],
];

/* =====================================================
   2. SESI, CSRF, FLASH MESSAGE, DAN AKSES
   ===================================================== */

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

function set_flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

/** Mengambil flash message lalu menghapusnya dari session. */
function ambil_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/** Halaman tujuan sesuai peran pengguna. */
function halaman_dashboard(string $peran): string
{
    $peta = [
        'warga'       => 'index.php',
        'petugas'     => 'petugas_dashboard.php',
        'koordinator' => 'koor_dashboard.php',
    ];

    return $peta[$peran] ?? 'login.php';
}

/** Halaman hanya bisa diakses oleh peran yang sesuai. */
function require_login(string $peran): void
{
    if (empty($_SESSION['id_pengguna']) || ($_SESSION['peran'] ?? '') !== $peran) {
        redirect('login.php');
    }

    $stmt = koneksi()->prepare('SELECT aktif FROM pengguna WHERE id_pengguna = ?');
    $stmt->execute([(int) $_SESSION['id_pengguna']]);
    if ((int) $stmt->fetchColumn() !== 1) {
        logout_pengguna();
        redirect('login.php');
    }
}

/** Hasil operasi standar: ['ok' => bool, 'pesan' => string]. */
function berhasil(string $pesan): array
{
    return ['ok' => true, 'pesan' => $pesan];
}

function gagal(string $pesan): array
{
    return ['ok' => false, 'pesan' => $pesan];
}

/* =====================================================
   3. AUTENTIKASI
   ===================================================== */

/**
 * Mencocokkan akun dan password dengan tabel pengguna.
 * Jika berhasil, menyimpan data pengguna ke session dan mengembalikan datanya.
 */
function login_pengguna(string $akun, string $password): ?array
{
    $stmt = koneksi()->prepare(
        'SELECT id_pengguna, akun, password, nama_simulasi, peran
         FROM pengguna WHERE akun = ? AND aktif = 1 LIMIT 1'
    );
    $stmt->execute([$akun]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return null;
    }

    session_regenerate_id(true);
    $_SESSION['id_pengguna']   = (int) $user['id_pengguna'];
    $_SESSION['akun']          = $user['akun'];
    $_SESSION['nama_simulasi'] = $user['nama_simulasi'];
    $_SESSION['peran']         = $user['peran'];

    return $user;
}

function logout_pengguna(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }

    session_destroy();
}

/* =====================================================
   4. WARGA (index.php)
   ===================================================== */

/** Data pelanggan beserta wilayah dan alamat, untuk formulir yang readonly. */
function ambil_data_pelanggan(int $idWarga): ?array
{
    $stmt = koneksi()->prepare(
        'SELECT p.id_pengguna, p.id_wilayah, p.akun, p.nama_simulasi, p.alamat, w.nama AS wilayah
         FROM pengguna p
         JOIN wilayah w ON w.id_wilayah = p.id_wilayah
         WHERE p.id_pengguna = ?'
    );
    $stmt->execute([$idWarga]);

    return $stmt->fetch() ?: null;
}

/** Daftar kategori aduan. */
function ambil_semua_kategori(): array
{
    return koneksi()
        ->query('SELECT id_kategori, nama FROM kategori WHERE aktif = 1 ORDER BY id_kategori')
        ->fetchAll();
}

/**
 * Menyimpan aduan baru beserta riwayat status awal Diajukan.
 * Nomor aduan dibuat otomatis: ADU-YYYYMMDD-XXX.
 */
function ajukan_aduan(int $idWarga, int $idKategori, string $uraian): array
{
    $uraian = trim($uraian);

    $idKategoriValid = array_map(static fn($k) => (int) $k['id_kategori'], ambil_semua_kategori());
    if (!in_array($idKategori, $idKategoriValid, true)) {
        return gagal('Pilih kategori pengaduan dari daftar.');
    }
    if ($uraian === '') {
        return gagal('Uraian keluhan wajib diisi.');
    }

    $pelanggan = ambil_data_pelanggan($idWarga);
    if (!$pelanggan) {
        return gagal('Data pelanggan tidak ditemukan.');
    }

    $db = koneksi();
    $waktu = date('Y-m-d H:i:s');
    $nomor = buat_nomor_aduan($db, $waktu);

    try {
        $db->beginTransaction();
        $db->prepare(
            "INSERT INTO pengaduan (nomor_aduan, id_warga, id_kategori, id_wilayah, id_petugas, uraian, status, waktu_masuk)
             VALUES (?, ?, ?, ?, NULL, ?, 'Diajukan', ?)"
        )->execute([$nomor, $idWarga, $idKategori, (int) $pelanggan['id_wilayah'], $uraian, $waktu]);
        $idAduan = (int) $db->lastInsertId();
        $db->prepare(
            'INSERT INTO tindak_lanjut (id_pengaduan, id_pengguna, status, catatan, waktu)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$idAduan, $idWarga, 'Diajukan', 'Aduan diajukan oleh warga.', $waktu]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
            return gagal('Gagal mengirim pengaduan, silakan coba lagi.');
        }
        throw $e;
    }

    return ['ok' => true, 'pesan' => "Pengaduan berhasil dikirim dengan nomor $nomor.", 'nomor' => $nomor];
}

/**
 * Memeriksa apakah nomor aduan milik warga ini.
 * Mengembalikan: 'ok', 'ditolak' (milik warga lain), atau 'tidak_ditemukan'.
 */
function cek_akses_aduan(int $idWarga, string $nomor): string
{
    $stmt = koneksi()->prepare('SELECT id_warga FROM pengaduan WHERE nomor_aduan = ?');
    $stmt->execute([$nomor]);
    $pemilik = $stmt->fetchColumn();

    if ($pemilik === false) {
        return 'tidak_ditemukan';
    }

    return (int) $pemilik === $idWarga ? 'ok' : 'ditolak';
}

/* =====================================================
   5. PETUGAS (petugas_dashboard.php)
   ===================================================== */

/**
 * Mengubah status aduan tugas petugas.
 * Validasi: aduan harus milik petugas, transisi harus diizinkan, dan catatan wajib diisi.
 * Riwayat (tindak_lanjut) dan status (pengaduan) disimpan dalam satu transaksi.
 */
function ubah_status_aduan(int $idPetugas, int $idPengaduan, string $statusBaru, string $catatan): array
{
    $db = koneksi();

    $stmt = $db->prepare('SELECT status FROM pengaduan WHERE id_pengaduan = ? AND id_petugas = ?');
    $stmt->execute([$idPengaduan, $idPetugas]);
    $statusSekarang = $stmt->fetchColumn();

    if ($statusSekarang === false) {
        return gagal('Aduan tidak ditemukan atau bukan tugas Anda.');
    }

    if (in_array($statusSekarang, ['Selesai', 'Ditolak'], true)) {
        return gagal("Aduan berstatus $statusSekarang dan tidak dapat diubah lagi.");
    }

    $diizinkan = TRANSISI_STATUS[$statusSekarang] ?? [];
    if (!in_array($statusBaru, $diizinkan, true)) {
        if ($statusSekarang === 'Diajukan' && $statusBaru === 'Selesai') {
            return gagal('Aduan belum diproses. Ubah status menjadi Diproses terlebih dahulu sebelum menyelesaikannya.');
        }
        if ($statusSekarang === 'Diproses' && $statusBaru === 'Ditolak') {
            return gagal('Penolakan hanya dapat dilakukan pada pemeriksaan awal (status Diajukan).');
        }
        return gagal("Perubahan status dari $statusSekarang ke $statusBaru tidak diizinkan.");
    }

    $catatan = trim($catatan);
    if ($catatan === '') {
        return gagal('Catatan wajib diisi. Status tidak diubah.');
    }

    try {
        $db->beginTransaction();

        $db->prepare(
            'INSERT INTO tindak_lanjut (id_pengaduan, id_pengguna, status, catatan, waktu)
             VALUES (?, ?, ?, ?, NOW())'
        )->execute([$idPengaduan, $idPetugas, $statusBaru, $catatan]);

        $db->prepare(
            'UPDATE pengaduan
             SET status = ?, waktu_selesai = IF(? = "Selesai", NOW(), NULL)
             WHERE id_pengaduan = ?'
        )->execute([$statusBaru, $statusBaru, $idPengaduan]);

        $db->commit();
    } catch (Throwable $ex) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        return gagal('Gagal menyimpan pembaruan. Silakan coba lagi.');
    }

    return berhasil("Status aduan berhasil diubah menjadi $statusBaru.");
}

/* =====================================================
   6. KOORDINATOR - ADUAN & PENUGASAN
   ===================================================== */

/** Kategori atau wilayah dengan aduan tertunda terbanyak dalam filter laporan. */
function tertunda_terbanyak(string $jenis, string $dari, string $sampai, array $filter = []): ?array
{
    $c = master_cfg($jenis);
    $filter['dari'] = $dari;
    $filter['sampai'] = $sampai;
    [$whereFilter, $paramFilter] = buat_filter_aduan($filter);
    $where = array_merge(["pg.status IN ('Diajukan', 'Diproses')"], $whereFilter);

    $sql = "SELECT m.nama, COUNT(*) AS jumlah
            FROM pengaduan pg
            JOIN {$c['tabel']} m ON m.{$c['kolom']} = pg.{$c['kolom']}
            WHERE " . implode(' AND ', $where) . "
            GROUP BY m.{$c['kolom']}, m.nama
            ORDER BY jumlah DESC
            LIMIT 1";

    $stmt = koneksi()->prepare($sql);
    $stmt->execute($paramFilter);

    return $stmt->fetch() ?: null;
}

/** Daftar petugas lapangan untuk dropdown penugasan. */
function ambil_daftar_petugas(): array
{
    return koneksi()
        ->query("SELECT id_pengguna, nama_simulasi FROM pengguna WHERE peran = 'petugas' AND aktif = 1 ORDER BY nama_simulasi")
        ->fetchAll();
}

/**
 * Menugaskan petugas ke aduan berstatus Diajukan dan mencatat penugasan.
 */
function tugaskan_petugas(int $idAduan, int $idPetugas, int $idKoordinator): array
{
    $db = koneksi();

    try {
        $db->beginTransaction();

        $cekPetugas = $db->prepare(
            "SELECT nama_simulasi, aktif FROM pengguna WHERE id_pengguna = ? AND peran = 'petugas' FOR UPDATE"
        );
        $cekPetugas->execute([$idPetugas]);
        $petugas = $cekPetugas->fetch();
        if (!$petugas) {
            $db->rollBack();
            return gagal('Petugas yang dipilih tidak valid.');
        }
        if (!(int) $petugas['aktif']) {
            $db->rollBack();
            return gagal('Petugas ini sudah nonaktif. Pilih petugas yang aktif untuk penugasan baru.');
        }

        $cekAduan = $db->prepare("SELECT status FROM pengaduan WHERE id_pengaduan = ? FOR UPDATE");
        $cekAduan->execute([$idAduan]);
        if ($cekAduan->fetchColumn() !== 'Diajukan') {
            $db->rollBack();
            return gagal('Penugasan hanya dapat dilakukan pada aduan berstatus Diajukan.');
        }

        $waktu = date('Y-m-d H:i:s');
        $db->prepare('UPDATE pengaduan SET id_petugas = ? WHERE id_pengaduan = ?')
           ->execute([$idPetugas, $idAduan]);
        $db->prepare(
            'INSERT INTO tindak_lanjut (id_pengaduan, id_pengguna, status, catatan, waktu)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([
            $idAduan,
            $idKoordinator,
            'Diajukan',
            "Petugas {$petugas['nama_simulasi']} ditugaskan oleh koordinator.",
            $waktu,
        ]);
        $db->commit();
    } catch (Throwable $ex) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        return gagal('Gagal menyimpan penugasan. Silakan coba lagi.');
    }

    return berhasil('Petugas berhasil ditugaskan. Status aduan tetap Diajukan.');
}

/* =====================================================
   7. KOORDINATOR - LAPORAN & STATISTIK
   ===================================================== */

/**
 * KPI berdasarkan filter laporan; rata_durasi hanya dihitung dari aduan selesai.
 */
function laporan_kpi(string $dari, string $sampai, array $filter = []): array
{
    $filter['dari'] = $dari;
    $filter['sampai'] = $sampai;
    [$whereFilter, $paramFilter] = buat_filter_aduan($filter);

    $stmt = koneksi()->prepare(
        "SELECT COUNT(*) AS total,
                SUM(pg.status = 'Selesai') AS selesai,
                ROUND(AVG(CASE WHEN pg.status = 'Selesai' AND pg.waktu_selesai IS NOT NULL
                               THEN DATEDIFF(pg.waktu_selesai, pg.waktu_masuk) END), 1) AS rata_durasi
         FROM pengaduan pg
         WHERE " . implode(' AND ', $whereFilter)
    );
    $stmt->execute($paramFilter);

    $hasil = $stmt->fetch();

    return [
        'total'       => (int) $hasil['total'],
        'selesai'     => (int) $hasil['selesai'],
        'rata_durasi' => $hasil['rata_durasi'] !== null ? (float) $hasil['rata_durasi'] : null,
    ];
}

/** Rekap jumlah aduan per kategori atau wilayah (termasuk yang bernilai 0). */
function rekap_master(string $jenis, string $dari, string $sampai): array
{
    $c = master_cfg($jenis);

    $stmt = koneksi()->prepare(
        "SELECT m.nama, COUNT(pg.id_pengaduan) AS jumlah
         FROM {$c['tabel']} m
         LEFT JOIN pengaduan pg ON pg.{$c['kolom']} = m.{$c['kolom']}
              AND DATE(pg.waktu_masuk) BETWEEN ? AND ?
         GROUP BY m.{$c['kolom']}, m.nama
         ORDER BY m.{$c['kolom']}"
    );
    $stmt->execute([$dari, $sampai]);

    return $stmt->fetchAll();
}

/** Rekap jumlah aduan per status, dalam urutan STATUS_LIST. */
function rekap_status(string $dari, string $sampai): array
{
    $stmt = koneksi()->prepare(
        'SELECT status, COUNT(*) AS jumlah
         FROM pengaduan
         WHERE DATE(waktu_masuk) BETWEEN ? AND ?
         GROUP BY status'
    );
    $stmt->execute([$dari, $sampai]);
    $per = array_column($stmt->fetchAll(), 'jumlah', 'status');

    $hasil = [];
    foreach (STATUS_LIST as $s) {
        $hasil[$s] = (int) ($per[$s] ?? 0);
    }

    return $hasil;
}

/* =====================================================
   8. DATA MASTER (wilayah & kategori)
   ===================================================== */

/** Konfigurasi tabel master, atau error jika jenisnya tidak dikenal. */
function master_cfg(string $jenis): array
{
    if (!isset(MASTER[$jenis])) {
        throw new InvalidArgumentException("Jenis data master tidak dikenal: $jenis");
    }

    return MASTER[$jenis];
}

/** Semua data master. Kolom id selalu diberi alias 'id'. */
function ambil_master(string $jenis): array
{
    $c = master_cfg($jenis);

    return koneksi()
        ->query("SELECT {$c['kolom']} AS id, kode, nama, aktif FROM {$c['tabel']} ORDER BY {$c['kolom']}")
        ->fetchAll();
}

/** Satu data master berdasarkan id, untuk mode ubah. */
function ambil_master_satu(string $jenis, int $id): ?array
{
    $c = master_cfg($jenis);

    $stmt = koneksi()->prepare(
        "SELECT {$c['kolom']} AS id, kode, nama FROM {$c['tabel']} WHERE {$c['kolom']} = ?"
    );
    $stmt->execute([$id]);

    return $stmt->fetch() ?: null;
}

/** Tambah data baru jika $id = 0, atau ubah nama jika $id > 0 (kode tidak diubah). */
function simpan_master(string $jenis, int $id, string $kode, string $nama): array
{
    $c = master_cfg($jenis);
    $kode = strtoupper(trim($kode));
    $nama = trim($nama);

    if ($kode === '' || $nama === '') {
        return gagal('Kode dan nama wajib diisi.');
    }

    try {
        if ($id > 0) {
            koneksi()->prepare("UPDATE {$c['tabel']} SET nama = ? WHERE {$c['kolom']} = ?")
                     ->execute([$nama, $id]);
            return berhasil("Data {$c['label']} berhasil diubah.");
        }

        koneksi()->prepare("INSERT INTO {$c['tabel']} (kode, nama) VALUES (?, ?)")
                 ->execute([$kode, $nama]);
        return berhasil("Data {$c['label']} berhasil ditambahkan.");
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {
            return gagal('Kode tersebut sudah digunakan oleh data lain.');
        }
        throw $ex;
    }
}

/**
 * Menghapus data master yang belum pernah dipakai aduan.
 * Jika sudah dipakai, data hanya dinonaktifkan (aktif = 0) agar riwayat tetap terbaca.
 */
function hapus_master(string $jenis, int $id): array
{
    $c = master_cfg($jenis);
    $db = koneksi();

    $cek = $db->prepare("SELECT COUNT(*) FROM pengaduan WHERE {$c['kolom']} = ?");
    $cek->execute([$id]);
    $dipakai = (int) $cek->fetchColumn();

    if ($dipakai > 0) {
        $db->prepare("UPDATE {$c['tabel']} SET aktif = 0 WHERE {$c['kolom']} = ?")->execute([$id]);
        return berhasil("Data {$c['label']} sudah dipakai pada $dipakai aduan, sehingga dinonaktifkan. Riwayat tetap dapat dibaca.");
    }

    $db->prepare("DELETE FROM {$c['tabel']} WHERE {$c['kolom']} = ?")->execute([$id]);
    return berhasil("Data {$c['label']} berhasil dihapus.");
}

/** Mengaktifkan atau menonaktifkan data master secara manual. */
function ubah_aktif_master(string $jenis, int $id): array
{
    $c = master_cfg($jenis);
    koneksi()->prepare("UPDATE {$c['tabel']} SET aktif = 1 - aktif WHERE {$c['kolom']} = ?")
             ->execute([$id]);

    return berhasil("Status {$c['label']} berhasil diubah.");
}

/* =====================================================
   PROFIL PETUGAS DAN PENGELOLAAN AKUN PETUGAS
   ===================================================== */

function ambil_profil_pengguna(int $idPengguna): ?array
{
    $stmt = koneksi()->prepare(
        'SELECT id_pengguna, akun, nama_simulasi, peran FROM pengguna WHERE id_pengguna = ?'
    );
    $stmt->execute([$idPengguna]);
    return $stmt->fetch() ?: null;
}

function ubah_password_pengguna(int $idPengguna, string $passwordLama, string $passwordBaru): array
{
    $stmt = koneksi()->prepare('SELECT password FROM pengguna WHERE id_pengguna = ?');
    $stmt->execute([$idPengguna]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($passwordLama, $hash)) {
        return gagal('Password saat ini tidak sesuai.');
    }
    if (strlen($passwordBaru) < 8) {
        return gagal('Password baru minimal 8 karakter.');
    }

    $stmt = koneksi()->prepare('UPDATE pengguna SET password = ? WHERE id_pengguna = ?');
    $stmt->execute([password_hash($passwordBaru, PASSWORD_DEFAULT), $idPengguna]);
    return berhasil('Password berhasil diubah.');
}

function tambah_petugas(string $akun, string $nama, string $password): array
{
    $akun = trim($akun);
    $nama = trim($nama);
    if (!preg_match('/^[A-Za-z0-9_.-]{3,20}$/', $akun)) {
        return gagal('Username harus 3-20 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.');
    }
    if ($nama === '' || strlen($nama) > 100) {
        return gagal('Nama petugas wajib diisi dan maksimal 100 karakter.');
    }
    if (strlen($password) < 8) {
        return gagal('Password petugas minimal 8 karakter.');
    }

    try {
        $stmt = koneksi()->prepare(
            "INSERT INTO pengguna (akun, password, nama_simulasi, peran) VALUES (?, ?, ?, 'petugas')"
        );
        $stmt->execute([$akun, password_hash($password, PASSWORD_DEFAULT), $nama]);
        return berhasil('Akun petugas berhasil ditambahkan.');
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {
            return gagal('Username tersebut sudah digunakan.');
        }
        throw $ex;
    }
}

function hapus_petugas(int $idPetugas): array
{
    $db = koneksi();
    $cek = $db->prepare("SELECT id_pengguna FROM pengguna WHERE id_pengguna = ? AND peran = 'petugas'");
    $cek->execute([$idPetugas]);
    if (!$cek->fetchColumn()) {
        return gagal('Akun petugas tidak ditemukan.');
    }

    $cekAduan = $db->prepare('SELECT COUNT(*) FROM pengaduan WHERE id_petugas = ?');
    $cekAduan->execute([$idPetugas]);
    $dipakaiAduan = (int) $cekAduan->fetchColumn() > 0;

    $cekRiwayat = $db->prepare('SELECT COUNT(*) FROM tindak_lanjut WHERE id_pengguna = ?');
    $cekRiwayat->execute([$idPetugas]);
    $dipakaiRiwayat = (int) $cekRiwayat->fetchColumn() > 0;

    if ($dipakaiAduan || $dipakaiRiwayat) {
        $db->prepare("UPDATE pengguna SET aktif = 0 WHERE id_pengguna = ? AND peran = 'petugas'")
           ->execute([$idPetugas]);
        return berhasil('Petugas sudah tercatat pada aduan atau riwayat tindak lanjut. Akun dinonaktifkan agar riwayat tetap terbaca.');
    }

    $stmt = $db->prepare("DELETE FROM pengguna WHERE id_pengguna = ? AND peran = 'petugas'");
    try {
        $stmt->execute([$idPetugas]);
        return $stmt->rowCount() ? berhasil('Akun petugas berhasil dihapus.') : gagal('Akun petugas tidak ditemukan.');
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {
            $db->prepare("UPDATE pengguna SET aktif = 0 WHERE id_pengguna = ? AND peran = 'petugas'")
               ->execute([$idPetugas]);
            return berhasil('Petugas sudah tercatat pada aduan atau riwayat tindak lanjut. Akun dinonaktifkan agar riwayat tetap terbaca.');
        }
        throw $ex;
    }
}

function ubah_aktif_petugas(int $idPetugas): array
{
    $db = koneksi();
    $stmt = $db->prepare(
        "UPDATE pengguna SET aktif = 1 - aktif WHERE id_pengguna = ? AND peran = 'petugas'"
    );
    $stmt->execute([$idPetugas]);
    if ($stmt->rowCount() === 0) {
        return gagal('Akun petugas tidak ditemukan.');
    }

    $cek = $db->prepare('SELECT aktif FROM pengguna WHERE id_pengguna = ?');
    $cek->execute([$idPetugas]);
    return (int) $cek->fetchColumn()
        ? berhasil('Akun petugas berhasil diaktifkan.')
        : berhasil('Akun petugas berhasil dinonaktifkan.');
}

function ambil_petugas_satu(int $idPetugas): ?array
{
    $stmt = koneksi()->prepare(
        "SELECT id_pengguna, akun, nama_simulasi FROM pengguna WHERE id_pengguna = ? AND peran = 'petugas'"
    );
    $stmt->execute([$idPetugas]);
    return $stmt->fetch() ?: null;
}

function ubah_petugas(int $idPetugas, string $nama, string $passwordBaru): array
{
    $nama = trim($nama);
    if ($nama === '' || strlen($nama) > 100) {
        return gagal('Nama petugas wajib diisi dan maksimal 100 karakter.');
    }
    if ($passwordBaru !== '' && strlen($passwordBaru) < 8) {
        return gagal('Password baru minimal 8 karakter.');
    }

    $cek = koneksi()->prepare(
        "SELECT id_pengguna FROM pengguna WHERE id_pengguna = ? AND peran = 'petugas'"
    );
    $cek->execute([$idPetugas]);
    if (!$cek->fetchColumn()) {
        return gagal('Akun petugas tidak ditemukan.');
    }

    if ($passwordBaru === '') {
        koneksi()->prepare('UPDATE pengguna SET nama_simulasi = ? WHERE id_pengguna = ?')
                 ->execute([$nama, $idPetugas]);
    } else {
        koneksi()->prepare('UPDATE pengguna SET nama_simulasi = ?, password = ? WHERE id_pengguna = ?')
                 ->execute([$nama, password_hash($passwordBaru, PASSWORD_DEFAULT), $idPetugas]);
    }

    return berhasil('Data petugas berhasil diubah.');
}

function ambil_daftar_petugas_lengkap(): array
{
    return koneksi()->query(
        "SELECT p.id_pengguna, p.akun, p.nama_simulasi, p.aktif, COUNT(pg.id_pengaduan) AS jumlah_aduan
         FROM pengguna p LEFT JOIN pengaduan pg ON pg.id_petugas = p.id_pengguna
         WHERE p.peran = 'petugas'
         GROUP BY p.id_pengguna, p.akun, p.nama_simulasi, p.aktif
         ORDER BY p.nama_simulasi"
    )->fetchAll();
}

function ambil_pengguna_admin(): array
{
    return koneksi()->query(
        'SELECT p.id_pengguna, p.akun, p.nama_simulasi, p.peran, p.aktif, w.nama AS wilayah
         FROM pengguna p
         LEFT JOIN wilayah w ON w.id_wilayah = p.id_wilayah
         ORDER BY p.peran, p.nama_simulasi'
    )->fetchAll();
}

function ambil_aduan_admin(): array
{
    return koneksi()->query(
        'SELECT pg.id_pengaduan, pg.nomor_aduan, pg.status, pg.waktu_masuk,
                warga.nama_simulasi AS warga, k.nama AS kategori, w.nama AS wilayah
         FROM pengaduan pg
         JOIN pengguna warga ON warga.id_pengguna = pg.id_warga
         JOIN kategori k ON k.id_kategori = pg.id_kategori
         JOIN wilayah w ON w.id_wilayah = pg.id_wilayah
         ORDER BY pg.waktu_masuk DESC'
    )->fetchAll();
}

function tambah_pengguna_admin(
    string $akun,
    string $nama,
    string $password,
    string $peran,
    int $idWilayah,
    string $alamat
): array {
    $akun = trim($akun);
    $nama = trim($nama);
    $alamat = trim($alamat);

    if (!preg_match('/^[A-Za-z0-9_.-]{3,20}$/', $akun)) {
        return gagal('ID akun harus 3-20 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.');
    }
    if ($nama === '' || strlen($nama) > 100) {
        return gagal('Nama wajib diisi dan maksimal 100 karakter.');
    }
    if (strlen($password) < 8) {
        return gagal('Password minimal 8 karakter.');
    }
    if (!in_array($peran, ['warga', 'petugas', 'koordinator'], true)) {
        return gagal('Role pengguna tidak valid.');
    }
    if (strlen($alamat) > 255) {
        return gagal('Alamat maksimal 255 karakter.');
    }

    if ($peran === 'warga') {
        $cekWilayah = koneksi()->prepare(
            'SELECT id_wilayah FROM wilayah WHERE id_wilayah = ? AND aktif = 1'
        );
        $cekWilayah->execute([$idWilayah]);
        if (!$cekWilayah->fetchColumn()) {
            return gagal('Pilih wilayah aktif untuk akun warga.');
        }
    } else {
        $idWilayah = 0;
        $alamat = '';
    }

    try {
        $stmt = koneksi()->prepare(
            'INSERT INTO pengguna (akun, password, nama_simulasi, peran, id_wilayah, alamat)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $akun,
            password_hash($password, PASSWORD_DEFAULT),
            $nama,
            $peran,
            $idWilayah > 0 ? $idWilayah : null,
            $alamat !== '' ? $alamat : null,
        ]);
        return berhasil('Akun pengguna berhasil ditambahkan.');
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {
            return gagal('ID akun tersebut sudah digunakan.');
        }
        throw $ex;
    }
}

function hapus_pengguna_admin(int $idPengguna, int $idKoordinator): array
{
    if ($idPengguna < 1) {
        return gagal('Pengguna tidak ditemukan.');
    }
    if ($idPengguna === $idKoordinator) {
        return gagal('Akun koordinator yang sedang digunakan tidak dapat dihapus.');
    }

    $db = koneksi();
    $stmt = $db->prepare('SELECT id_pengguna FROM pengguna WHERE id_pengguna = ?');
    $stmt->execute([$idPengguna]);
    if (!$stmt->fetchColumn()) {
        return gagal('Pengguna tidak ditemukan.');
    }

    $stmt = $db->prepare(
        'SELECT
            (SELECT COUNT(*) FROM pengaduan WHERE id_warga = ? OR id_petugas = ?) +
            (SELECT COUNT(*) FROM tindak_lanjut WHERE id_pengguna = ?)'
    );
    $stmt->execute([$idPengguna, $idPengguna, $idPengguna]);
    if ((int) $stmt->fetchColumn() > 0) {
        $db->prepare('UPDATE pengguna SET aktif = 0 WHERE id_pengguna = ?')
           ->execute([$idPengguna]);
        return berhasil('Pengguna memiliki riwayat terkait, sehingga akunnya dinonaktifkan agar data lama tetap terbaca.');
    }

    $stmt = $db->prepare('DELETE FROM pengguna WHERE id_pengguna = ?');
    try {
        $stmt->execute([$idPengguna]);
        return $stmt->rowCount()
            ? berhasil('Akun pengguna berhasil dihapus.')
            : gagal('Pengguna tidak ditemukan.');
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {
            $db->prepare('UPDATE pengguna SET aktif = 0 WHERE id_pengguna = ?')
               ->execute([$idPengguna]);
            return berhasil('Pengguna memiliki riwayat terkait, sehingga akunnya dinonaktifkan agar data lama tetap terbaca.');
        }
        throw $ex;
    }
}

function hapus_semua_aduan_admin(): array
{
    $db = koneksi();
    $db->beginTransaction();
    try {
        $jumlah = (int) $db->query('SELECT COUNT(*) FROM pengaduan')->fetchColumn();
        $db->exec('DELETE FROM pengaduan');
        $sisaAduan = (int) $db->query('SELECT COUNT(*) FROM pengaduan')->fetchColumn();
        $sisaRiwayat = (int) $db->query('SELECT COUNT(*) FROM tindak_lanjut')->fetchColumn();
        if ($sisaAduan !== 0 || $sisaRiwayat !== 0) {
            throw new RuntimeException('Penghapusan aduan tidak berhasil sepenuhnya.');
        }
        $db->commit();
        return berhasil("$jumlah aduan dan seluruh riwayat tindak lanjut terkait berhasil dihapus.");
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

/* =====================================================
   9. FUNGSI BERSAMA
   ===================================================== */

/**
 * Membuat klausa WHERE dari filter pencarian.
 * Kunci filter: cari, kategori, wilayah, status, hari (7/30), tanggal, dari, sampai.
 */
function buat_filter_aduan(array $filter, string $alias = 'pg'): array
{
    $where = [];
    $params = [];

    if (!empty($filter['cari'])) {
        $where[] = "$alias.nomor_aduan LIKE ?";
        $params[] = '%' . $filter['cari'] . '%';
    }
    if (!empty($filter['kategori'])) {
        $where[] = "$alias.id_kategori = ?";
        $params[] = (int) $filter['kategori'];
    }
    if (!empty($filter['wilayah'])) {
        $where[] = "$alias.id_wilayah = ?";
        $params[] = (int) $filter['wilayah'];
    }
    if (!empty($filter['status'])) {
        $where[] = "$alias.status = ?";
        $params[] = $filter['status'];
    }
    if (!empty($filter['hari'])) {
        $where[] = "DATE($alias.waktu_masuk) >= ?";
        $params[] = date('Y-m-d', strtotime('-' . (int) $filter['hari'] . ' days'));
    }
    $dariF = $filter['dari'] ?? '';
    $sampaiF = $filter['sampai'] ?? '';
    if ($dariF !== '' && $sampaiF !== '') {
        if ($dariF > $sampaiF) {
            [$dariF, $sampaiF] = [$sampaiF, $dariF];
        }
        $where[] = "DATE($alias.waktu_masuk) BETWEEN ? AND ?";
        $params[] = $dariF;
        $params[] = $sampaiF;
    } elseif ($dariF !== '') {
        $where[] = "DATE($alias.waktu_masuk) >= ?";
        $params[] = $dariF;
    } elseif ($sampaiF !== '') {
        $where[] = "DATE($alias.waktu_masuk) <= ?";
        $params[] = $sampaiF;
    }
    if (!empty($filter['tanggal'])) {
        $where[] = "DATE($alias.waktu_masuk) = ?";
        $params[] = $filter['tanggal'];
    }

    return [$where, $params];
}

/**
 * Query utama daftar aduan untuk semua peran.
 * $kondisi dan $parameter : kondisi wajib per peran (mis. id_warga = ?).
 * $filter                 : filter dari pengguna (lihat buat_filter_aduan).
 */
function cari_aduan(array $kondisi, array $parameter, array $filter = []): array
{
    [$whereFilter, $paramFilter] = buat_filter_aduan($filter);

    $semuaKondisi = array_merge(['1 = 1'], $kondisi, $whereFilter);
    $semuaParam = array_merge($parameter, $paramFilter);

    $sql = 'SELECT pg.*, k.nama AS kategori, w.nama AS wilayah,
                   pl.nama_simulasi AS pelanggan, pl.alamat, pt.nama_simulasi AS petugas
            FROM pengaduan pg
            JOIN kategori k ON k.id_kategori = pg.id_kategori
            JOIN wilayah w ON w.id_wilayah = pg.id_wilayah
            JOIN pengguna pl ON pl.id_pengguna = pg.id_warga
            LEFT JOIN pengguna pt ON pt.id_pengguna = pg.id_petugas
            WHERE ' . implode(' AND ', $semuaKondisi) . '
            ORDER BY pg.waktu_masuk DESC';

    $stmt = koneksi()->prepare($sql);
    $stmt->execute($semuaParam);

    return $stmt->fetchAll();
}

/** Riwayat tindak lanjut suatu aduan, dari yang paling lama. */
function ambil_tindak_lanjut(int $idPengaduan): array
{
    $stmt = koneksi()->prepare(
        'SELECT tl.status, tl.catatan, tl.waktu, pt.nama_simulasi AS oleh
         FROM tindak_lanjut tl
         JOIN pengguna pt ON pt.id_pengguna = tl.id_pengguna
         WHERE tl.id_pengaduan = ?
         ORDER BY tl.waktu ASC, tl.id_tindak_lanjut ASC'
    );
    $stmt->execute([$idPengaduan]);

    return $stmt->fetchAll();
}

/** Nomor aduan otomatis: ADU-YYYYMMDD-XXX. */
function buat_nomor_aduan(PDO $db, string $waktu): string
{
    $prefix = 'ADU-' . date('Ymd', strtotime($waktu)) . '-';

    $stmt = $db->prepare('SELECT MAX(CAST(SUBSTRING(nomor_aduan, 14) AS UNSIGNED)) FROM pengaduan WHERE nomor_aduan LIKE ?');
    $stmt->execute([$prefix . '%']);

    $maxUrut = (int) $stmt->fetchColumn();

    return $prefix . str_pad((string) ($maxUrut + 1), 3, '0', STR_PAD_LEFT);
}

/** Semua kategori termasuk yang nonaktif, untuk tabel rekap dan master. */
function ambil_kategori_lengkap(): array
{
    return koneksi()
        ->query('SELECT id_kategori, kode, nama, aktif FROM kategori ORDER BY id_kategori')
        ->fetchAll();
}

/**
 * Rekap per wilayah dalam rentang tanggal masuk: total, tertunda (Diajukan & Diproses),
 * jumlah per kategori, dan jumlah per status. Satu query dengan agregasi kondisional.
 * Mengembalikan ['baris' => [...], 'total' => [...]].
 */
function rekap_wilayah_lengkap(string $dari, string $sampai, array $kategoriList, array $filter = []): array
{
    $filter['dari'] = $dari;
    $filter['sampai'] = $sampai;
    $idWilayah = (int) ($filter['wilayah'] ?? 0);
    unset($filter['wilayah']);
    [$whereFilter, $paramFilter] = buat_filter_aduan($filter);

    $select = [
        'w.id_wilayah', 'w.nama', 'w.aktif',
        'COUNT(pg.id_pengaduan) AS total',
        "COALESCE(SUM(CASE WHEN pg.status IN ('Diajukan', 'Diproses') THEN 1 ELSE 0 END), 0) AS tertunda",
    ];
    $paramSelect = [];

    foreach ($kategoriList as $k) {
        $id = (int) $k['id_kategori'];
        $select[] = "COALESCE(SUM(CASE WHEN pg.id_kategori = ? THEN 1 ELSE 0 END), 0) AS kat_$id";
        $paramSelect[] = $id;
    }
    foreach (STATUS_LIST as $i => $s) {
        $select[] = "COALESCE(SUM(CASE WHEN pg.status = ? THEN 1 ELSE 0 END), 0) AS st_$i";
        $paramSelect[] = $s;
    }

    $whereWilayah = $idWilayah > 0 ? ' WHERE w.id_wilayah = ?' : '';
    $paramWilayah = $idWilayah > 0 ? [$idWilayah] : [];
    $sql = 'SELECT ' . implode(', ', $select) . '
            FROM wilayah w
            LEFT JOIN pengaduan pg ON pg.id_wilayah = w.id_wilayah
                 AND ' . implode(' AND ', $whereFilter) . $whereWilayah . '
            GROUP BY w.id_wilayah, w.nama, w.aktif
            ORDER BY w.id_wilayah';

    $stmt = koneksi()->prepare($sql);
    $stmt->execute(array_merge($paramSelect, $paramFilter, $paramWilayah));

    $total = ['total' => 0, 'tertunda' => 0, 'kategori' => [], 'status' => []];
    foreach ($kategoriList as $k) {
        $total['kategori'][(int) $k['id_kategori']] = 0;
    }
    foreach (STATUS_LIST as $s) {
        $total['status'][$s] = 0;
    }

    $baris = [];
    foreach ($stmt->fetchAll() as $r) {
        $b = [
            'id'       => (int) $r['id_wilayah'],
            'nama'     => $r['nama'],
            'aktif'    => (int) $r['aktif'],
            'total'    => (int) $r['total'],
            'tertunda' => (int) $r['tertunda'],
            'kategori' => [],
            'status'   => [],
        ];

        foreach ($kategoriList as $k) {
            $id = (int) $k['id_kategori'];
            $b['kategori'][$id] = (int) $r["kat_$id"];
            $total['kategori'][$id] += $b['kategori'][$id];
        }
        foreach (STATUS_LIST as $i => $s) {
            $b['status'][$s] = (int) $r["st_$i"];
            $total['status'][$s] += $b['status'][$s];
        }

        $total['total']    += $b['total'];
        $total['tertunda'] += $b['tertunda'];
        $baris[] = $b;
    }

    return ['baris' => $baris, 'total' => $total];
}

/** Daftar aduan berstatus Diproses yang sesuai dengan filter laporan. */
function daftar_aduan_diproses(string $dari, string $sampai, array $filter = []): array
{
    $filter['dari'] = $dari;
    $filter['sampai'] = $sampai;

    return array_reverse(cari_aduan(["pg.status = 'Diproses'"], [], $filter));
}

/** Validasi tanggal format YYYY-MM-DD. */
function valid_tanggal(string $tanggal): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);

    return $d !== false && $d->format('Y-m-d') === $tanggal;
}
