# Changelog Revisi Proyek Pengaduan Air Bersih (Tirta Musi)

Dokumen ini mencatat perubahan terhadap versi sebelumnya dan cara mengujinya.
Setiap perubahan dikaitkan dengan aspek di panduan dosen agar mudah ditelusuri saat menulis laporan Bab IV.

## Daftar file yang diubah

| File | Jenis | Perubahan |
|---|---|---|
| backend.php | Diubah | Filter periode dari-sampai; kategori aktif saja pada formulir; hapus_master menonaktifkan data yang sudah dipakai; ubah_aktif_master; ambil_kategori_lengkap; rekap_wilayah_lengkap; daftar_aduan_diproses; ambil_master menyertakan kolom aktif |
| koor_dashboard.php | Ditulis ulang | KPI periode; kartu kategori dan wilayah tertunda terbanyak; grafik kategori; tabel rekap per wilayah (DataTables, bisa diurutkan); tabel aduan masih diproses; tombol Cetak Laporan dan CSS cetak |
| index.php | Diubah | Token sekali pakai pada formulir pengaduan; tombol kirim dinonaktifkan setelah diklik |
| petugas_dashboard.php | Diubah | Filter periode dari-sampai menggantikan satu tanggal |
| koor_penugasan.php | Diubah | Filter periode dari-sampai menggantikan satu tanggal |
| koor_master_kategori.php | Diubah | Kolom status; tombol Aktifkan/Nonaktifkan; konfirmasi hapus yang menjelaskan nonaktif |
| koor_master_wilayah.php | Diubah | Sama seperti kategori |
| database.sql | Diubah | Kolom aktif pada tabel wilayah dan kategori |
| migrasi_aktif.sql | Baru | ALTER TABLE untuk database yang sudah terlanjur diimpor |
| README.md | Diubah | Koreksi klaim real-time; catatan migrasi; langkah mencoba alur lengkap |

## Kaitan dengan aspek panduan

- **Fungsi dan alur utama (30):** token sekali pakai dan tombol nonaktif mencegah pengajuan ganda; alur penugasan sampai selesai tidak berubah.
- **Data dan perhitungan (15):** data master yang sudah dipakai tidak dihapus lagi, sehingga riwayat tetap terbaca.
- **Laporan manajerial (15):** tabel rekap per wilayah memuat total, tertunda, kategori, dan status; daftar aduan diproses tersedia; cetak laporan tersedia.
- **Pengujian dan dokumentasi (10):** README mendapat langkah migrasi dan alur uji; changelog ini memuat daftar uji.

## Cara menguji ulang

Jalankan urutan berikut setelah database diimpor (atau setelah migrasi dijalankan).

1. **Uji 1 - akses warga:** masuk sebagai Warga 10293847, lalu coba buka nomor aduan warga lain dengan mengubah parameter `nomor` di URL. Harus muncul pesan akses ditolak (403).
2. **Uji 2 - penolakan tanpa alasan:** masuk sebagai Koordinator hendra, tugaskan aduan baru ADU dari langkah README (status Diajukan) ke robi. Lalu masuk sebagai Petugas robi, pilih status Ditolak, kosongkan catatan. Sistem harus meminta catatan dan status tidak berubah.
3. **Uji 3 - lompatan status:** tidak bisa dilakukan dari antarmuka karena tombol hanya menampilkan transisi yang diizinkan. Periksa dengan menjelaskan aturan transisi di `TRANSISI_STATUS`.
4. **Uji 4 - rata-rata durasi dan aduan diproses:** buka Statistik dengan periode 1 November sampai 30 November 2026. Rata-rata durasi harus tampil. Tabel Aduan Masih Diproses harus menampilkan aduan Diproses (misalnya ADU-20261127-002, ADU-20261125-004, ADU-20261124-005).
5. **Tabel rekap:** klik judul kolom Total Aduan dan Tertunda untuk mengurutkan. Pada setiap baris, total harus sama dengan jumlah keempat status.
6. **Tertunda terbanyak:** kartu kategori dan wilayah tertunda harus sesuai dengan baris yang disorot kuning pada tabel.
7. **Cetak:** klik Cetak Laporan. Sidebar dan form filter tidak ikut tercetak.
8. **Anti klik ganda:** di formulir pengaduan, klik Kirim Pengaduan dua kali dengan cepat. Hanya satu aduan baru yang tercatat di Riwayat Aduan.
9. **Nonaktifkan master:** di Data Master Kategori, nonaktifkan salah satu kategori yang sudah dipakai, lalu hapus. Data tidak hilang, statusnya berubah menjadi Nonaktif, dan riwayat aduan tetap menampilkan nama kategori tersebut.
10. **Periode di petugas dan koordinator:** pilih rentang tanggal pada Daftar Tugas (petugas) dan Aduan & Penugasan (koordinator). Hasil harus sesuai rentang.

Catatan: kode ini belum dijalankan di lingkungan PHP dan MySQL. Lakukan seluruh uji di atas sebelum menyerahkan proyek.
