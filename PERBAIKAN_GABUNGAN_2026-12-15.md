# SIPACAK - Paket Perbaikan Gabungan (15 Desember 2026)

Paket ini menggabungkan pembaruan tabel periode Super Admin, alur onboarding petugas tiga tahap, dan penanganan akses lintas-role yang sebelumnya dapat menampilkan 403.

## Perubahan yang digabungkan

1. **Halaman `super-admin/periode/{periode}`**
   - Kolom: Nama, Email / Username, ID Sobat / NIP, Jenis Petugas, Role Akun, Biodata, Password, Dibuat.
   - Pencarian nama, email, username, ID Sobat, dan NIP.
   - Filter jenis petugas, role akun, status biodata, dan status password.
   - Pagination mempertahankan parameter pencarian/filter.

2. **Onboarding petugas tiga tahap**
   - Tahap 1: biodata.
   - Tahap 2: ganti password.
   - Tahap 3: upload foto profil wajib.
   - Status onboarding baru selesai setelah foto profil berhasil disimpan.
   - Akun lama yang sudah mengisi biodata tetapi belum memiliki foto profil akan diarahkan ke tahap foto.

3. **Penanganan 403 lintas-role**
   - Pengguna yang membuka URL milik role lain diarahkan ke dashboard sesuai role akunnya, bukan diberi halaman 403.
   - Hak akses tidak diperluas: middleware tetap membatasi setiap halaman berdasarkan role.
   - Root `.htaccess` diarahkan langsung ke `public/index.php` agar request halaman awal tidak bergantung pada directory listing.

## Setelah mengekstrak ZIP

Jalankan dari folder project yang berisi file `artisan`:

```bash
php artisan migrate --force
php artisan optimize:clear
php artisan storage:link
```

Untuk Apache/Hostinger, pastikan document root domain mengarah ke folder `public` Laravel (atau gunakan konfigurasi `public_html/index.php` yang sudah ada pada hosting). Jangan menimpa `.env` produksi dengan `.env` lokal dari komputer.

Jika masih muncul 403 setelah langkah di atas, catat URL yang dibuka dan apakah halaman 403 berasal dari Laravel atau halaman bawaan Apache/hosting; kedua sumber itu memerlukan penanganan berbeda.
