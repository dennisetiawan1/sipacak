INTEGRASI SUPER ADMIN SIPACAK
================================

Project utama: sipacakoi
Sumber fitur Super Admin: sipacak_oi

Perubahan yang digabung:
- Dashboard Super Admin berbasis periode tahunan.
- Pengelolaan petugas per periode, filter/pencarian, dan riwayat perubahan biodata.
- Import petugas Mitra/Organik dan alur onboarding foto profil.
- Pengelolaan SK Pelaksanaan Kegiatan per periode (CRUD dan PDF).
- Administrasi tahunan untuk KPA, PPK, dan Bendahara.
- Model, migration, view, CSS, command, dan route pendukung.

Fitur target yang dipertahankan:
- Operator Admin, monitoring honor, pendapatan, BAST, progress honor,
  dan fitur admin/petugas lain yang sudah ada di sipacakoi.

CATATAN DATABASE
- Jangan menjalankan migrate:fresh atau menghapus database.
- Backup database sipacak_super terlebih dahulu.
- Periksa .env agar DB_DATABASE=sipacak_super.
- Jalankan:
    php artisan optimize:clear
    php artisan migrate --pretend
  Tinjau daftar SQL yang akan dijalankan, lalu jika aman:
    php artisan migrate
- Periksa/siapkan konfigurasi SIPACAK_PETUGAS_DEFAULT_PASSWORD sesuai aturan aplikasi.
- Perintah pembuatan akun Super Admin tersedia melalui:
    php artisan list
  Cari command CreateSipacakSuperAdmin sebelum menjalankannya.
- Jangan menjalankan command pembuatan akun berulang tanpa memeriksa implementasinya.

PENGUJIAN
- Pemeriksaan sintaks PHP untuk file app dan routes berhasil.
- route:list belum dapat dijalankan pada lingkungan pemeriksaan karena ekstensi
  PHP mbstring tidak tersedia di lingkungan tersebut. Jalankan di Laragon dengan
  ekstensi mbstring aktif untuk verifikasi route dan migrasi.
