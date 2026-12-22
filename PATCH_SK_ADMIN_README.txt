PENAMBAHAN KELOLA SK PADA ADMIN SIPACAK

1. Super Admin tetap membuat materi/master SK pada menu Periode Tahunan > SK.
   Bagian Menimbang, Dasar Hukum, dan Diktum menjadi materi acuan.
2. Admin membuka Dashboard Kegiatan > Kelola SK.
3. Admin memilih materi SK dari periode tahunan yang sesuai dengan tahun mulai kegiatan.
4. SIPACAK menyalin materi SK ke ruang lingkup kegiatan (salinan terpisah; materi master Super Admin tidak tertimpa).
5. Admin melengkapi nomor/tahun SK, tahun anggaran, nama kegiatan, rumusan Menetapkan,
   tim pelaksana, data DIPA, pembiayaan/honor, tanggal/tempat penetapan, nama Kepala BPS,
   dan lampiran petugas.
6. Daftar petugas awal diambil otomatis dari penugasan pada kegiatan tersebut. Admin dapat
   mengubah isi lampiran atau menambah/menghapus baris tanpa mengubah data penugasan asli.
7. Preview/Unduh PDF menggunakan template PDF SK yang sama dengan Super Admin.

MIGRASI BARU:
- 2026_12_22_000001_add_admin_activity_scope_to_sk_pelaksanaan.php

Jalankan di root project:
php artisan migrate
php artisan optimize:clear

Catatan: uji artisan view:cache pada lingkungan build terhenti karena ekstensi PHP mbstring
(tidak tersedia fungsi mb_split). File PHP yang disentuh telah lolos php -l.
