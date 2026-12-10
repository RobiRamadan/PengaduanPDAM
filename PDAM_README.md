# Dokumentasi Sistem Pengaduan Layanan Air Bersih

Dokumen ini merangkum alur dan implementasi aplikasi agar dapat dipakai sebagai konteks untuk menyusun laporan proyek. Penjelasan merujuk pada source code dan skema database saat ini; contoh transaksi di bawah bersifat ilustrasi, bukan data aktual.

## 1. Gambaran umum

Aplikasi web ini mengelola pengaduan layanan air bersih dari pengajuan warga hingga penanganan petugas. Koordinator memantau statistik, mengelola data master, dan menugaskan pengaduan kepada petugas. Wilayah pengaduan diambil dari data akun warga, bukan dimasukkan ulang oleh warga pada formulir.

Alur utama:

```text
Warga mengajukan aduan
        |
        v
Status Diajukan + riwayat awal
        |
        v
Koordinator memantau dan menugaskan petugas
        |
        v
Petugas memeriksa aduan dan mencatat tindak lanjut
        |
        +----> Diproses ----> Selesai
        |
        +----> Ditolak (dengan alasan)
        |
        v
Warga melihat status dan riwayat terbaru
```

## 2. Peran dan hak akses

| Peran | Halaman dan kewenangan |
|---|---|
| **Warga** | Masuk menggunakan ID pelanggan; membuat aduan; melihat data pelanggan yang terisi otomatis; memantau aduan dan riwayat miliknya sendiri. |
| **Petugas** | Masuk menggunakan username; melihat aduan yang ditugaskan kepadanya; memperbarui status sesuai alur dan mencatat tindak lanjut; mengelola profil dan kata sandi. |
| **Koordinator** | Masuk menggunakan username; melihat statistik dan daftar aduan; memfilter laporan; menugaskan aduan kepada petugas; mengelola kategori, wilayah, dan akun petugas. |

Pemeriksaan akses dilakukan di server melalui `require_login()` dan pemeriksaan peran di `backend.php`; menu yang disembunyikan di antarmuka bukan satu-satunya lapisan kontrol. Akun nonaktif tidak dapat masuk. Permintaan yang tidak memiliki sesi/peran sesuai diarahkan ke halaman login.

## 3. Alur proses sistem

### 3.1 Masuk dan sesi

1. Pengguna memasukkan akun dan password di `login.php`.
2. `login_pengguna()` mencari akun aktif di tabel `pengguna`, lalu memverifikasi password menggunakan `password_verify()`.
3. Jika berhasil, ID pengguna, akun, nama, dan peran disimpan dalam sesi. ID sesi diperbarui setelah autentikasi.
4. Pengguna diarahkan sesuai peran: warga ke `index.php`, petugas ke `petugas_dashboard.php`, dan koordinator ke `koor_dashboard.php`.
5. Keluar memanggil `logout_pengguna()` dan menghapus sesi.

### 3.2 Pengajuan aduan oleh warga

1. Warga membuka tab **Formulir Aduan** pada `index.php`.
2. Nomor pelanggan, nama, wilayah, dan alamat ditampilkan dari data akun sebagai informasi readonly.
3. Warga memilih kategori aktif dan mengisi uraian keluhan.
4. Server memvalidasi CSRF, token formulir, kategori, dan uraian.
5. Sistem mengambil `id_wilayah` dari profil warga, membuat nomor aduan dengan pola `ADU-YYYYMMDD-XXX`, lalu memasukkan aduan dan riwayat status awal `Diajukan` ke database dalam transaksi.
6. Warga diarahkan ke **Riwayat Aduan** untuk melihat hasil pengajuan.

Lokasi tidak dikirim ulang melalui form. Karena itu, kebenaran wilayah aduan bergantung pada data wilayah di akun warga.

### 3.3 Penugasan oleh koordinator

1. Koordinator membuka `koor_penugasan.php` dan melihat daftar aduan.
2. Daftar dapat dicari berdasarkan nomor aduan serta difilter menurut kategori, wilayah, status, dan rentang tanggal.
3. Koordinator memilih petugas aktif dan mengirim penugasan.
4. Sistem memperbarui petugas yang ditugaskan pada aduan dan mencatat aktivitas penugasan di riwayat tindak lanjut.

### 3.4 Penanganan oleh petugas

1. Petugas membuka `petugas_dashboard.php`; daftar dibatasi pada aduan yang ditugaskan kepada akun tersebut.
2. Petugas dapat mencari nomor aduan dan memfilter kategori, wilayah, status, serta tanggal.
3. Petugas memperbarui status dan menulis catatan tindak lanjut. Transisi status divalidasi server.
4. Perubahan status dan catatan disimpan sebagai riwayat, sehingga urutan penanganan dapat ditampilkan kepada warga dan koordinator.
5. Penolakan memerlukan alasan/catatan. Status akhir pengaduan ditampilkan pada riwayat warga.

Alur status yang digunakan adalah `Diajukan` → `Diproses` → `Selesai`, dengan `Ditolak` sebagai status alternatif untuk aduan yang tidak dapat diterima. Transisi yang sah dan kewajiban catatan diperiksa di fungsi perubahan status backend, bukan hanya melalui kontrol antarmuka.

### 3.5 Pemantauan oleh warga

1. Warga membuka tab **Riwayat Aduan** di `index.php`.
2. Sistem hanya mengambil aduan milik pengguna yang sedang masuk.
3. Warga dapat mencari nomor aduan, memfilter kategori/status/tanggal, membuka rincian, dan membaca riwayat tindak lanjut.
4. Akses langsung ke nomor aduan milik warga lain ditolak; nomor yang tidak ditemukan menghasilkan respons tidak ditemukan.

### 3.6 Data master

- `koor_master_kategori.php`: menambah, mengaktifkan/nonaktifkan, dan menghapus kategori. Kategori yang sudah dipakai aduan dinonaktifkan agar riwayat tetap terbaca.
- `koor_master_wilayah.php`: menambah, mengubah nama, mengaktifkan/nonaktifkan, dan menghapus wilayah. Wilayah yang sudah dipakai aduan juga dinonaktifkan, bukan dihapus.
- `koor_master_petugas.php`: membuat, mengubah, menonaktifkan/mengaktifkan, dan menghapus akun petugas. Petugas yang sudah dirujuk aduan/riwayat dinonaktifkan agar referensi riwayat tidak rusak.

## 4. Use case

| ID | Aktor | Use case | Hasil |
|---|---|---|---|
| UC-01 | Semua peran | Masuk dan keluar | Sesi dibuat atau diakhiri; halaman tujuan disesuaikan dengan peran. |
| UC-02 | Warga | Mengajukan aduan | Aduan baru berstatus `Diajukan`, memiliki nomor unik, wilayah akun, dan riwayat awal. |
| UC-03 | Warga | Melihat riwayat aduan | Hanya aduan milik warga tersebut yang dapat dibaca. |
| UC-04 | Koordinator | Memantau statistik | KPI, grafik, rekap wilayah, dan daftar aduan dalam periode/filter aktif ditampilkan. |
| UC-05 | Koordinator | Menyaring dan mencetak laporan | Statistik dapat dibatasi dengan tanggal, kategori, wilayah, dan status, lalu dicetak. |
| UC-06 | Koordinator | Menugaskan petugas | Aduan dikaitkan dengan petugas dan aktivitas penugasan masuk ke riwayat. |
| UC-07 | Petugas | Menangani aduan | Status diperbarui dengan validasi dan catatan tindak lanjut. |
| UC-08 | Koordinator | Mengelola data master | Data kategori, wilayah, dan petugas dapat dikelola tanpa merusak referensi historis. |
| UC-09 | Petugas | Mengelola profil | Petugas dapat memperbarui profil/kata sandi melalui `petugas_profil.php`. |

## 5. ERD

```mermaid
erDiagram
    WILAYAH ||--o{ PENGGUNA : "wilayah akun warga"
    WILAYAH ||--o{ PENGADUAN : "lokasi aduan"
    KATEGORI ||--o{ PENGADUAN : "mengelompokkan"
    PENGGUNA ||--o{ PENGADUAN : "mengajukan sebagai warga"
    PENGGUNA o|--o{ PENGADUAN : "ditugaskan sebagai petugas"
    PENGADUAN ||--o{ TINDAK_LANJUT : "memiliki riwayat"
    PENGGUNA ||--o{ TINDAK_LANJUT : "mencatat"

    WILAYAH {
        int id_wilayah PK
        varchar kode UK
        varchar nama
        tinyint aktif
    }
    KATEGORI {
        int id_kategori PK
        varchar kode UK
        varchar nama
        tinyint aktif
    }
    PENGGUNA {
        int id_pengguna PK
        varchar akun UK
        varchar password
        varchar nama_simulasi
        enum peran
        tinyint aktif
        int id_wilayah FK
        varchar alamat
    }
    PENGADUAN {
        int id_pengaduan PK
        varchar nomor_aduan UK
        int id_warga FK
        int id_kategori FK
        int id_wilayah FK
        int id_petugas FK
        text uraian
        enum status
        datetime waktu_masuk
        datetime waktu_selesai
    }
    TINDAK_LANJUT {
        int id_tindak_lanjut PK
        int id_pengaduan FK
        int id_pengguna FK
        enum status
        text catatan
        datetime waktu
    }
```

`id_petugas` dan `id_wilayah` pada pengguna dapat bernilai `NULL` sesuai peran. `id_petugas` pada aduan juga nullable sebelum penugasan. Relasi `tindak_lanjut.id_pengaduan` menggunakan `ON DELETE CASCADE`, sehingga riwayat ikut terhapus jika aduan dihapus. Relasi ke pengguna, kategori, dan wilayah menjaga integritas data.

## 6. Kamus data

Tipe data di bawah mengikuti `database.sql`.

### `wilayah`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_wilayah` | `INT`, PK, auto increment | Identitas wilayah. |
| `kode` | `VARCHAR(10)`, unik, wajib | Kode wilayah, misalnya `WLY-01`. |
| `nama` | `VARCHAR(100)`, wajib | Nama kecamatan/wilayah layanan. |
| `aktif` | `TINYINT(1)`, default 1 | Penanda aktif/nonaktif. Nonaktif saat ini merupakan status administratif; belum otomatis mencegah aduan memakai wilayah tersebut. |

### `kategori`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_kategori` | `INT`, PK, auto increment | Identitas kategori. |
| `kode` | `VARCHAR(10)`, unik, wajib | Kode kategori, misalnya `KTG-01`. |
| `nama` | `VARCHAR(100)`, wajib | Nama kategori aduan. |
| `aktif` | `TINYINT(1)`, default 1 | Penanda aktif; kategori aktif yang tersedia dipakai pada form warga. |

### `pengguna`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_pengguna` | `INT`, PK, auto increment | Identitas pengguna. |
| `akun` | `VARCHAR(20)`, unik, wajib | ID pelanggan bagi warga; username bagi staf. |
| `password` | `VARCHAR(255)`, wajib | Hash password, bukan password plaintext. |
| `nama_simulasi` | `VARCHAR(100)`, wajib | Nama tampilan pengguna. |
| `peran` | `ENUM('warga','petugas','koordinator')`, wajib | Menentukan hak akses. |
| `aktif` | `TINYINT(1)`, default 1 | Akun aktif/nonaktif; akun nonaktif tidak dapat login. |
| `id_wilayah` | `INT`, nullable, FK | Wilayah akun warga; biasanya `NULL` untuk staf. |
| `alamat` | `VARCHAR(255)`, nullable | Alamat warga; tidak dipakai untuk petugas/koordinator. |

### `pengaduan`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_pengaduan` | `INT`, PK, auto increment | Identitas internal aduan. |
| `nomor_aduan` | `VARCHAR(20)`, unik, wajib | Nomor publik berpola `ADU-YYYYMMDD-XXX`. |
| `id_warga` | `INT`, wajib, FK | Pengguna warga yang membuat aduan. |
| `id_kategori` | `INT`, wajib, FK | Kategori aduan. |
| `id_wilayah` | `INT`, wajib, FK | Wilayah yang disalin dari data akun warga saat pengajuan. |
| `id_petugas` | `INT`, nullable, FK | Petugas yang ditugaskan; `NULL` berarti belum ditugaskan. |
| `uraian` | `TEXT`, wajib | Deskripsi keluhan. |
| `status` | `ENUM('Diajukan','Diproses','Selesai','Ditolak')`, wajib | Status terkini aduan. |
| `waktu_masuk` | `DATETIME`, wajib | Waktu aduan dibuat. |
| `waktu_selesai` | `DATETIME`, nullable | Waktu penyelesaian, bila selesai. |

### `tindak_lanjut`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_tindak_lanjut` | `INT`, PK, auto increment | Identitas peristiwa riwayat. |
| `id_pengaduan` | `INT`, wajib, FK, cascade delete | Aduan yang dicatat. |
| `id_pengguna` | `INT`, wajib, FK | Pengguna pencatat, misalnya warga, petugas, atau koordinator. |
| `status` | `ENUM('Diajukan','Diproses','Selesai','Ditolak')`, wajib | Status pada peristiwa riwayat tersebut. |
| `catatan` | `TEXT`, wajib | Keterangan pengajuan, penugasan, atau penanganan. |
| `waktu` | `DATETIME`, wajib | Waktu peristiwa dicatat. |

## 7. Laporan dan statistik

Halaman `koor_dashboard.php` mengambil periode dari parameter GET `dari` dan `sampai`, serta filter `kategori`, `wilayah`, dan `status`. Tanggal divalidasi dan urutannya dibetulkan bila tanggal awal melewati tanggal akhir.

Informasi yang disajikan:

- **Total Aduan**, **Aduan Selesai**, dan **Rata-rata Durasi Penyelesaian** sebagai KPI.
- **Kategori Tertunda Terbanyak** dan **Wilayah Tertunda Terbanyak**, berdasarkan aduan berstatus `Diajukan` atau `Diproses`.
- Pie chart **Aduan per Kategori** dan **Aduan per Status**, dengan angka pada irisan/legenda.
- Bar chart **Jumlah Aduan per Wilayah**, ditampilkan pada satu baris penuh karena jumlah wilayah dapat banyak.
- Tabel rincian per wilayah berisi total, tertunda, jumlah per kategori, dan jumlah per status. Wilayah dengan nilai tertunda tertinggi disorot.
- Daftar aduan yang masih diproses pada periode laporan.
- Tombol **Cetak Laporan** menggunakan dialog cetak browser. Area filter tidak ikut dicetak.

Query dan agregasi berada di fungsi laporan pada `backend.php`; diagram hanya mengubah penyajian dan menggunakan array data hasil backend.

## 8. Rancangan layar

- **Login (`login.php`)**: layar masuk sederhana berisi logo, input akun, password, tombol masuk, dan pesan kesalahan bila autentikasi gagal.
- **Warga (`index.php`)**: navbar dan dua tab, **Formulir Aduan** serta **Riwayat Aduan**. Form menampilkan data pelanggan readonly, kategori, uraian, dan tombol kirim. Riwayat menampilkan filter, daftar aduan yang dapat dibuka, status, dan kronologi.
- **Petugas (`petugas_dashboard.php`)**: navbar petugas, identitas petugas, filter pencarian, serta kartu aduan yang ditugaskan. Rincian aduan menyediakan form pembaruan status dan catatan. `petugas_profil.php` menyediakan pengelolaan profil/kata sandi.
- **Koordinator (`koor_dashboard.php`)**: navbar koordinator, kartu KPI, filter laporan yang dapat dibuka/tutup, dua pie chart, satu bar chart wilayah, tabel rekap, dan daftar aduan yang masih diproses. Tombol cetak membuka print browser.
- **Penugasan (`koor_penugasan.php`)**: pencarian dan filter aduan, rincian aduan, serta kontrol penugasan ke petugas.
- **Data master**: `koor_master.php` menjadi navigasi ke halaman kategori, wilayah, dan petugas. Masing-masing halaman menyediakan form kelola data serta tabel daftar/status.
- **Pola mobile**: navbar memakai tombol burger Bootstrap Collapse dengan menu mengambang; filter dan rincian dapat dilipat; tabel menggunakan wrapper responsif agar dapat digeser pada layar sempit.

## 9. Teknologi dan struktur aplikasi

- **Server-side:** PHP 8.x, PDO, dan ekstensi `pdo_mysql`.
- **Database:** MySQL/MariaDB dengan InnoDB, foreign key, transaksi, dan charset `utf8mb4`.
- **UI:** Bootstrap 5.3.3, Bootstrap Icons 1.11.3, dan font Inter melalui CDN.
- **Grafik:** Chart.js 4.4.1.
- **Tabel statistik:** jQuery 3.7.1 dan DataTables 1.13.8.
- **Server web:** Apache atau Nginx; pengembangan lokal menggunakan Laragon.

| File | Tanggung jawab |
|---|---|
| `index.php` | Form pengajuan dan riwayat warga. |
| `login.php`, `logout.php` | Autentikasi dan pengakhiran sesi. |
| `petugas_dashboard.php` | Daftar tugas dan pembaruan status petugas. |
| `petugas_profil.php` | Profil dan perubahan kata sandi petugas. |
| `koor_dashboard.php` | KPI, filter laporan, grafik, tabel rekap, dan daftar aduan diproses. |
| `koor_penugasan.php` | Pencarian aduan dan penugasan petugas. |
| `koor_master.php` | Halaman navigasi data master koordinator. |
| `koor_master_kategori.php` | Kelola kategori. |
| `koor_master_wilayah.php` | Kelola wilayah. |
| `koor_master_petugas.php` | Kelola akun petugas. |
| `backend.php` | Koneksi domain, autentikasi, validasi, operasi data, dan query. |
| `koneksi.php` | Konfigurasi dan pembuatan koneksi PDO. |
| `tampilan.php` | Escape HTML, CSRF input, flash message, format waktu/status, dan komponen tampilan. |
| `header.php`, `footer.php` | Kerangka HTML dan pemuatan aset global. |
| `petugas_navbar.php`, `koor_sidebar.php` | Navigasi peran petugas dan koordinator. |
| `style.css` | Gaya visual, layout dashboard, dan responsivitas. |
| `database.sql` | Skema dan seed data demonstrasi. |
| `Images/Logo-PDAM-Tirta-Musi.png` | Logo yang digunakan navbar/login. |

## 10. Contoh transaksi

### Contoh A — Warga mengirim aduan

Data ilustrasi: akun `10293847`, wilayah akun `Ilir Timur I`, kategori `Air Tidak Mengalir`.

1. Warga masuk dengan akun dan password.
2. Warga mengisi uraian “Air tidak mengalir sejak pagi” dan mengirim formulir.
3. Sistem tidak meminta wilayah lagi; `id_wilayah` dibaca dari akun warga.
4. Sistem membuat nomor baru, misalnya `ADU-20261209-001`, memasukkan aduan dengan status `Diajukan`, lalu mencatat riwayat awal.
5. Warga melihat nomor aduan dan status tersebut di riwayat.

Secara konseptual transaksi membuat satu baris `pengaduan` dan minimal satu baris `tindak_lanjut`. Nomor contoh di atas hanya ilustrasi.

### Contoh B — Koordinator menugaskan dan petugas menyelesaikan

1. Koordinator mencari nomor aduan dan memilih petugas aktif.
2. `pengaduan.id_petugas` diisi dan peristiwa penugasan dicatat.
3. Petugas melihat aduan pada daftar tugasnya, mengubah status ke `Diproses`, dan mencatat hasil pemeriksaan.
4. Setelah perbaikan, petugas mengubah status ke `Selesai` dengan catatan penyelesaian.
5. Warga melihat status terbaru dan kronologi tindak lanjut; laporan koordinator menghitung aduan sesuai filter tanggal/status.

## 11. Fungsi yang telah tersedia

- Autentikasi berbasis role dan pembatasan akses halaman di server.
- Hash dan verifikasi password; sesi diperbarui setelah login.
- Proteksi CSRF pada form POST.
- Token satu kali untuk mencegah pengiriman formulir aduan yang sama berulang dari token yang sama.
- Validasi kategori aktif, uraian, transisi status, tanggal, penugasan, dan input master.
- Nomor aduan otomatis dan pencatatan riwayat status/tindak lanjut.
- Pembatasan akses riwayat warga berdasarkan pemilik aduan.
- Pencarian dan filter aduan sesuai role.
- Penghapusan master yang sudah dirujuk diubah menjadi penonaktifan agar riwayat tetap terbaca.
- Layout responsif, navbar mobile Bootstrap Collapse, filter yang dapat dibuka/tutup, dan konfirmasi hapus dengan Bootstrap Modal.
- Cetak laporan statistik melalui browser.

## 12. Contoh hasil laporan

Berikut contoh ilustratif, bukan hasil query dari database lokal saat ini. Misalkan laporan difilter untuk satu bulan, semua kategori/wilayah/status:

| Ukuran laporan | Contoh hasil |
|---|---:|
| Total aduan | 8 |
| Diajukan | 2 |
| Diproses | 3 |
| Selesai | 2 |
| Ditolak | 1 |
| Aduan selesai | 2 |
| Jumlah per kategori | 3 + 3 + 2 = 8 |
| Jumlah per wilayah | 3 + 2 + 2 + 1 = 8 |

Angka pie kategori, pie status, bar wilayah, KPI, tabel rincian, dan daftar diproses harus konsisten dengan aduan yang lolos filter periode. Untuk laporan aktual, ambil angka dari aplikasi/database setelah menentukan periode; database Laragon yang diperiksa saat ini telah dikosongkan menjadi 0 aduan.

## 13. Hasil dan catatan pengujian

### Pemeriksaan yang pernah dilakukan

- PHP lint berhasil pada halaman PHP yang diubah selama pengerjaan, termasuk `index.php`, `koor_dashboard.php`, `koor_penugasan.php`, `petugas_dashboard.php`, `koor_master_wilayah.php`, navbar, `header.php`, dan `backend.php`.
- Pemeriksaan `git diff --check` tidak menemukan whitespace error.
- Query daftar pengguna dan daftar aduan berhasil dijalankan pada database lokal.
- Operasi tambah/hapus pengguna diuji dalam transaksi yang kemudian di-rollback; data uji tidak ditinggalkan.
- Setelah pengguna meminta pengosongan database lokal, jumlah yang terverifikasi adalah **0 aduan** dan **0 tindak lanjut**. Akun dan data master tidak dihapus.

Pemeriksaan tersebut bukan pengganti uji penerimaan penuh. Tidak ada hasil dari automated test suite atau pengujian lintas browser yang dapat diklaim di sini.

### Skenario uji manual untuk laporan

1. Login dengan akun aktif untuk masing-masing role; pastikan diarahkan ke halaman yang sesuai.
2. Coba akses halaman role lain; pastikan pengguna tidak memperoleh akses.
3. Login dengan akun nonaktif; pastikan autentikasi ditolak.
4. Warga mengirim aduan dengan kategori valid; pastikan nomor, wilayah akun, status awal, dan riwayat tercatat.
5. Coba kirim tanpa uraian/kategori dan kirim ulang menggunakan token lama; pastikan validasi berjalan.
6. Warga membuka aduan milik sendiri dan mencoba nomor milik warga lain; hanya data sendiri yang dapat ditampilkan.
7. Koordinator mencari/filter aduan, menugaskan petugas aktif, dan mencoba input/ID petugas tidak valid.
8. Petugas mencoba transisi status yang valid/tidak valid, catatan kosong, serta penolakan tanpa alasan.
9. Pastikan perubahan status menambah riwayat dan hasilnya terbaca warga.
10. Uji CRUD master. Hapus kategori/wilayah/petugas yang sudah memiliki referensi dan pastikan tetap terbaca sebagai nonaktif pada data historis.
11. Uji laporan dengan periode/filter berbeda; cocokkan total KPI, grafik, tabel rincian, dan daftar diproses terhadap data aduan.
12. Uji tampilan dan tombol navbar/filter/modal pada lebar mobile dan desktop; uji cetak laporan.

## 14. Batasan dan catatan operasional

- Status `aktif` pada wilayah saat ini belum menjadi penanda “sedang diperbaiki” dan belum mencegah wilayah tersebut dipakai pada aduan. Data wilayah juga menjadi referensi akun warga dan laporan historis.
- Data lokasi warga tidak diperbarui melalui formulir aduan; perubahan wilayah/alamat harus dilakukan pada data akun di database atau melalui fitur pengelolaan yang sesuai.
- Daftar pengguna koordinator dapat mengelola petugas melalui halaman master petugas; pembuatan akun warga dan koordinator bukan bagian dari form master petugas.
- `database.sql` berisi `DROP DATABASE IF EXISTS tirta_musi` sebelum membuat ulang database. Mengimpornya pada server yang sudah berisi data akan menghapus database lama; backup dan tinjau file terlebih dahulu.
- `koneksi.php` berisi nilai koneksi lokal Laragon (`root` tanpa password) sebagai konfigurasi awal. Ganti dengan kredensial database hosting sebelum deployment, dan jangan gunakan kredensial demo untuk produksi.
- Bootstrap, ikon, font, Chart.js, jQuery, dan DataTables dimuat dari CDN; tampilan/fitur terkait memerlukan akses internet kecuali aset tersebut dipindah menjadi aset lokal.
