PERBAIKAN FITUR GENERATE SK SIPACAK — 28 DESEMBER 2026

Perubahan utama:
1. SK Admin sekarang dibuat per SUBKEGIATAN. Halaman Kelola SK menampilkan setiap subkegiatan secara terpisah.
2. Satu subkegiatan hanya memiliki satu SK (unique sub_kegiatan_id). Relasi penugasan diambil dari penugasan.sub_kegiatan_id; petugas dari subkegiatan lain tidak ikut tercampur.
3. Pembuatan SK ditolak jika subkegiatan belum memiliki petugas yang valid.
4. Dasar hukum disalin dari materi Super Admin ke snapshot SK saat draft dibuat. Perubahan template Super Admin tidak mengubah snapshot SK yang sudah ada.
5. Data petugas lampiran disalin dari penugasan subkegiatan pada saat draft dibuat dan disegarkan kembali dari penugasan terbaru setiap kali Admin menyimpan pembaruan SK.
6. DIPA disimpan per tahun anggaran pada tabel sk_dipa_settings dan otomatis ditawarkan kembali saat SK lain pada tahun yang sama dibuat.
7. Status SK berubah menjadi diterbitkan setelah Admin menyimpan kelengkapan SK. PDF menggunakan FPDI + TCPDF, bukan DomPDF.
8. Super Admin tetap hanya mengelola butir dasar hukum. Urutan butir dapat diubah dengan tombol naik/turun.

File penting:
- app/Http/Controllers/Admin/SkPelaksanaanController.php
- app/Http/Controllers/SuperAdmin/SkPelaksanaanController.php
- app/Services/SkPelaksanaanPdf.php
- resources/views/admin/sk/
- resources/views/super-admin/sk/
- routes/web.php
- app/Models/SkPelaksanaan.php
- app/Models/SubKegiatan.php

MIGRASI BARU:
- 2026_12_28_000001_scope_sk_to_sub_kegiatan.php
  Menambahkan sub_kegiatan_id, status, index, dan unique constraint satu SK per subkegiatan.
- 2026_12_28_000002_create_sk_dipa_settings_table.php
  Menyimpan nomor dan tanggal pengesahan DIPA per tahun anggaran.

LANGKAH SETELAH UPDATE:
1. Backup database dan file aplikasi terlebih dahulu.
2. Pastikan PHP hosting memiliki ekstensi yang dibutuhkan Laravel dan TCPDF (minimal mbstring, dom, gd sesuai kebutuhan).
3. Upload/replace file proyek.
4. Jalankan:
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan optimize:clear
5. Super Admin: buka Periode Tahunan > Materi Dasar Hukum SK, susun butir sesuai urutan.
6. Admin: buka kegiatan > Kelola SK, pilih subkegiatan, buat SK, lengkapi nomor SK, DIPA, tanggal, dan penandatangan; periksa petugas lalu simpan dan preview PDF.

PENGUJIAN:
- File PHP yang disentuh lolos php -l.
- Artisan route:list dan view:cache tidak dapat dijalankan di lingkungan build karena ekstensi PHP mbstring (mb_split) tidak tersedia.
- Pengujian database, skenario multi-subkegiatan, dan render PDF end-to-end tetap perlu dilakukan pada lingkungan Laravel dengan ekstensi PHP lengkap dan database uji.
