# Sistem Pengaduan Layanan Air Bersih (Simulasi Perumda Tirta Musi)

Sistem Pengaduan Layanan Air Bersih Perumda Tirta Musi Kota Palembang adalah aplikasi berbasis web yang dirancang untuk mengelola dan memantau alur penanganan aduan masyarakat terkait layanan air bersih secara terstruktur dan transparan.

Sistem ini mendukung 3 peran pengguna dengan hak akses yang disesuaikan:
- **Warga (Pelanggan):** Mengajukan pengaduan keluhan air bersih serta memantau status dan riwayat penanganannya.
- **Petugas Lapangan:** Menerima penugasan aduan, memperbarui status pengerjaan, dan mencatat hasil tindak lanjut penanganan di lapangan.
- **Koordinator:** Memantau statistik kinerja layanan, mendistribusikan aduan kepada petugas lapangan, dan mengelola data master (kategori, wilayah, dan petugas).

---

## Kebutuhan Sistem

Untuk menjalankan aplikasi ini, komputer/server membutuhkan:
- **PHP:** Versi 7.4 atau 8.x (menggunakan ekstensi `pdo_mysql`).
- **Database:** MySQL versi 5.7+ atau MariaDB 10.2+.
- **Web Server:** Apache atau Nginx (seperti Laragon, XAMPP, atau MAMP).
- **Web Browser:** Browser modern (Google Chrome, Mozilla Firefox, Microsoft Edge, atau Safari).
- **Koneksi Internet:** Diperlukan saat memuat halaman karena pustaka antarmuka seperti **Bootstrap 5** dan **Chart.js** dimuat langsung dari CDN.

---

## Langkah Instalasi

1. **Unduh/Salin Proyek**  
   Letakkan folder proyek `aduanpdam` ke dalam direktori web server Anda (misalnya `C:\laragon\www\` di Laragon atau `htdocs` di XAMPP).

2. **Impor Database**  
   Buat database baru atau langsung impor file `database.sql` yang tersedia di akar folder proyek:
   - Melalui **phpMyAdmin**: Buat database atau langsung gunakan menu *Import* lalu pilih file `database.sql`.
   - Melalui **Command Line / Terminal**:
     ```bash
     mysql -u root -p < database.sql
     ```
   File `database.sql` otomatis membuat database `tirta_musi` beserta seluruh tabel, relasi, dan data awal/demo.

3. **Konfigurasi Koneksi Database**  
   Buka file `koneksi.php` dan sesuaikan pengaturan kredensial MySQL Anda jika diperlukan (misalnya nilai `DB_USER` dan `DB_PASS`):
   ```php
   const DB_HOST    = 'localhost';
   const DB_NAME    = 'tirta_musi';
   const DB_USER    = 'root';
   const DB_PASS    = '';
   ```

4. **Jalankan Aplikasi**  
   Buka web browser dan akses halaman login melalui URL lokal Anda, contohnya:
   ```
   http://localhost/aduanpdam/login.php
   ```

---

## Akun Demo

Seluruh akun demo menggunakan kata sandi (*password*): **`password`**

| Akun / Username | Nama Pengguna | Peran | Password |
|---|---|---|---|
| `10293847` | Budi Santoso | Warga | `password` |
| `10293848` | Siti Aminah | Warga | `password` |
| `10293849` | Riki | Warga | `password` |
| `10293850` | Dedi Kurniawan | Warga | `password` |
| `10293851` | Lia Anggraini | Warga | `password` |
| `andi` | Andi Saputra | Petugas Lapangan | `password` |
| `rina` | Rina Marlina | Petugas Lapangan | `password` |
| `robi` | Robi Ramadan | Petugas Lapangan | `password` |
| `hendra` | Hendra Wijaya | Koordinator | `password` |

---

## Fitur Utama per Peran

### 1. Peran Warga
Warga yang telah masuk ke sistem dapat membuat pengaduan baru melalui formulir keluhan dengan memilih kategori pengaduan dan menuliskan rincian lokasi atau kendala yang dialami. Warga juga dapat melihat daftar riwayat aduan milik pribadi, memantau perubahan status aduan (muat ulang halaman untuk melihat pembaruan terbaru), serta membaca catatan tindak lanjut dari petugas lapangan tanpa bisa mengakses aduan milik warga lain.

### 2. Peran Petugas Lapangan
Petugas memiliki dasbor khusus yang menampilkan daftar seluruh aduan yang ditugaskan oleh Koordinator. Petugas dapat memperbarui status pengerjaan aduan (misalnya mengubah status menjadi *Diproses*, *Selesai*, atau *Ditolak* bila tidak valid) disertai dengan catatan rinci penanganan di lapangan. Selain itu, petugas juga dapat mengelola profil dan mengubah kata sandi akun secara mandiri.

### 3. Peran Koordinator
Koordinator mengelola operasional pengaduan secara menyeluruh melalui dasbor statistik interaktif yang menampilkan grafik komposisi aduan per kategori dan status, KPI total aduan, serta daftar aduan yang sedang diproses beserta lama durasinya. Koordinator bertugas mendistribusikan aduan yang masuk kepada petugas lapangan yang sesuai, serta mengelola data master sistem yang mencakup kategori pengaduan, wilayah operasional, dan akun petugas lapangan. Data master yang sudah dipakai aduan dinonaktifkan, bukan dihapus. Laporan statistik dapat dicetak melalui tombol **Cetak Laporan**.


---

## Pembaruan untuk Database yang Sudah Ada

Jika database `tirta_musi` sudah terlanjur diimpor dari versi sebelumnya, jalankan `migrasi_aktif.sql` satu kali sebelum memakai aplikasi:

```bash
mysql -u root -p < migrasi_aktif.sql
```

Impor baru dari `database.sql` sudah memuat kolom ini, sehingga migrasi tidak perlu dijalankan.

---

## Cara Mencoba Satu Alur Lengkap

1. Masuk sebagai **Warga** (`10293847` / `password`), buka *Formulir Aduan*, lalu kirim pengaduan baru. Catat nomor aduan yang muncul.
2. Masuk sebagai **Koordinator** (`hendra` / `password`), buka *Aduan & Penugasan*, cari nomor tersebut, lalu tugaskan petugas (misalnya `robi`).
3. Masuk sebagai **Petugas** (`robi` / `password`), ubah status ke *Diproses*, lalu ke *Selesai* dengan mengisi catatan.
4. Masuk kembali sebagai **Koordinator**, buka *Statistik*, dan periksa KPI, tabel rekap wilayah, serta daftar aduan yang diproses.
5. Masuk sebagai **Warga** lagi, buka *Riwayat Aduan*, dan pastikan status serta riwayat tindak lanjut sudah terbaru.
