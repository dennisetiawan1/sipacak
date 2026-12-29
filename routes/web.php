<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

use App\Http\Controllers\Auth\{
    AuthenticatedSessionController,
    RegisteredUserController,
    PasswordResetOtpController
};

use App\Http\Controllers\Admin\SkPelaksanaanController as AdminSkPelaksanaanController;
use App\Http\Controllers\Admin\{
    BastController,
    DaftarHonorController,
    DashboardController as AdminDashboard,
    HonorMonitoringController,
    PetugasController as AdminPetugasController,
    KegiatanController,
    PenugasanController,
    LpdController,
    KwitansiController,
    MonitoringController,
    SubKegiatanController,
    SubKegiatanDashboardController,
    PendapatanController,
    PerjanjianKerjaController
};

use App\Http\Controllers\Petugas\{
    DashboardController as PetugasDashboard,
    ProgressController,
    DokumenController,
    SubKegiatanController as PetugasSubKegiatanController,
    ProgressHonorController,
    OnboardingController
};

use App\Http\Controllers\SuperAdmin\{
    DashboardController as SuperAdminDashboard,
    PetugasAccountController,
    PetugasImportController,
    PeriodeTahunanController,
    PeriodePetugasController
};

use App\Http\Controllers\OperatorAdmin\{
    DashboardController as OperatorAdminDashboard,
    LpdController as OperatorAdminLpdController
};


// =====================================================
// HOME
// =====================================================

use App\Http\Controllers\SuperAdmin\SkPelaksanaanController;
use App\Http\Controllers\SuperAdmin\AdministrasiTahunanController;

Route::get('/', fn () => redirect()->route('login'))->name('home');


// =====================================================
// GUEST / AUTH
// =====================================================

Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');

    Route::get('/forgot-password', [PasswordResetOtpController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetOtpController::class, 'send'])
        ->middleware('throttle:10,15')
        ->name('password.email');

    Route::get('/verify-reset-otp', [PasswordResetOtpController::class, 'showVerify'])->name('password.otp.verify');
    Route::post('/verify-reset-otp', [PasswordResetOtpController::class, 'verify'])
        ->middleware('throttle:10,15')
        ->name('password.otp.check');

    Route::post('/resend-reset-otp', [PasswordResetOtpController::class, 'resend'])
        ->middleware('throttle:10,15')
        ->name('password.otp.resend');

    Route::get('/reset-password/otp', [PasswordResetOtpController::class, 'showReset'])->name('password.otp.reset');
    Route::post('/reset-password/otp', [PasswordResetOtpController::class, 'reset'])
        ->middleware('throttle:10,15')
        ->name('password.otp.update');
});


// =====================================================
// AUTHENTICATED
// =====================================================

Route::middleware('auth')->group(function () {

    // Sajikan foto profil dari disk public tanpa bergantung pada symlink storage:link.
    Route::get('/profile-photo', function (\Illuminate\Http\Request $request) {
        $path = $request->user()->profile_photo_path;
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'private, max-age=300',
        ]);
    })->name('profile.photo');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/petugas/profil', [OnboardingController::class, 'showProfile'])
        ->middleware('role:petugas')
        ->name('petugas.profile.show');
    Route::get('/petugas/profil/edit', [OnboardingController::class, 'editProfile'])
        ->middleware('role:petugas')
        ->name('petugas.profile.edit');
    Route::put('/petugas/profil', [OnboardingController::class, 'updateProfile'])
        ->middleware('role:petugas')
        ->name('petugas.profile.update');

    // Dashboard berdasarkan role pengguna
    Route::get('/dashboard', function () {

        $user = auth()->user();

        if ($user->role === 'super_admin') {
            return redirect()->route('super-admin.dashboard');
        }

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($user->role === 'operator_admin') {
            return redirect()->route('operator-admin.dashboard');
        }

        if ($user->onboarding_required) {
            return redirect()->route(
                $user->profile_completed_at
                    ? 'petugas.onboarding.password'
                    : 'petugas.onboarding.profile'
            );
        }

        return redirect()->route('petugas.dashboard');

    })->name('dashboard');


    // =================================================
    // ONBOARDING PETUGAS
    // =================================================

    Route::middleware(['role:petugas', 'petugas.onboarding'])->group(function () {

        Route::get('/petugas/onboarding/profile', [OnboardingController::class, 'profile'])
            ->name('petugas.onboarding.profile');

        Route::post('/petugas/onboarding/profile', [OnboardingController::class, 'updateProfile'])
            ->name('petugas.onboarding.profile.update');

        Route::get('/petugas/onboarding/photo', [OnboardingController::class, 'photo'])->middleware(['role:petugas', 'petugas.onboarding'])->name('petugas.onboarding.photo');
        Route::post('/petugas/onboarding/photo', [OnboardingController::class, 'updatePhoto'])->middleware(['role:petugas', 'petugas.onboarding'])->name('petugas.onboarding.photo.update');

        Route::get('/petugas/onboarding/password', [OnboardingController::class, 'password'])
            ->name('petugas.onboarding.password');

        Route::post('/petugas/onboarding/password', [OnboardingController::class, 'updatePassword'])
            ->name('petugas.onboarding.password.update');
    });


    // =================================================
    // SUPER ADMIN
    // =================================================

    Route::middleware(['role:super_admin'])
        ->prefix('super-admin')
        ->name('super-admin.')
        ->group(function () {

            Route::get('/dashboard', SuperAdminDashboard::class)->name('dashboard');

            Route::get('/petugas', [PetugasAccountController::class, 'index'])
                ->name('petugas.index');

            Route::get('/periode', [PeriodeTahunanController::class, 'index'])
                ->name('periode.index');

            Route::post('/periode', [PeriodeTahunanController::class, 'store'])
                ->name('periode.store');

            Route::get('/periode/{periode}', [PeriodeTahunanController::class, 'show'])
                ->name('periode.show');

            Route::get('/periode/{periode}/administrasi', [AdministrasiTahunanController::class, 'edit'])
                ->name('periode.administrasi.edit');
            Route::put('/periode/{periode}/administrasi', [AdministrasiTahunanController::class, 'update'])
                ->name('periode.administrasi.update');
            Route::get('/periode/{periode}/bast', [AdministrasiTahunanController::class, 'bast'])
                ->name('periode.bast');
            Route::get('/periode/{periode}/sk', [SkPelaksanaanController::class, 'index'])
                ->name('periode.sk.index');
            Route::get('/periode/{periode}/sk/create', [SkPelaksanaanController::class, 'create'])
                ->name('periode.sk.create');
            Route::post('/periode/{periode}/sk', [SkPelaksanaanController::class, 'store'])
                ->name('periode.sk.store');
            Route::get('/periode/{periode}/sk/{sk}', [SkPelaksanaanController::class, 'show'])
                ->name('periode.sk.show');
            Route::get('/periode/{periode}/sk/{sk}/edit', [SkPelaksanaanController::class, 'edit'])
                ->name('periode.sk.edit');
            Route::put('/periode/{periode}/sk/{sk}', [SkPelaksanaanController::class, 'update'])
                ->name('periode.sk.update');
            Route::delete('/periode/{periode}/sk/{sk}', [SkPelaksanaanController::class, 'destroy'])
                ->name('periode.sk.destroy');
            Route::get('/periode/{periode}/sk/{sk}/pdf', [SkPelaksanaanController::class, 'pdf'])
                ->name('periode.sk.pdf');


            Route::get('/periode/{periode}/petugas/{petugas}/edit', [PeriodePetugasController::class, 'edit'])
                ->name('periode.petugas.edit');

            Route::put('/periode/{periode}/petugas/{petugas}', [PeriodePetugasController::class, 'update'])
                ->name('periode.petugas.update');

            Route::delete('/periode/{periode}/petugas/{petugas}', [PeriodePetugasController::class, 'destroy'])
                ->name('periode.petugas.destroy');

            Route::get('/periode/{periode}/import/{jenis}', [PetugasImportController::class, 'create'])
                ->whereIn('jenis', ['mitra', 'organik'])
                ->name('import.create');

            Route::post('/periode/{periode}/import/{jenis}/preview', [PetugasImportController::class, 'preview'])
                ->whereIn('jenis', ['mitra', 'organik'])
                ->name('import.preview');

            Route::post('/periode/{periode}/import/{jenis}/confirm', [PetugasImportController::class, 'confirm'])
                ->whereIn('jenis', ['mitra', 'organik'])
                ->name('import.confirm');
        });


    // =================================================
    // OPERATOR ADMIN
    // =================================================

    Route::middleware(['role:operator_admin'])
        ->prefix('operator-admin')
        ->name('operator-admin.')
        ->group(function () {

            Route::get('/dashboard', OperatorAdminDashboard::class)->name('dashboard');

            Route::get('/kegiatan/{kegiatan}/lpd', [OperatorAdminLpdController::class, 'index'])
                ->name('lpd.index');

            Route::get('/kegiatan/{kegiatan}/lpd/progress/{progress}', [OperatorAdminLpdController::class, 'showProgress'])
                ->name('lpd.progress.show');

            Route::get('/kegiatan/{kegiatan}/lpd/progress/{progress}/photo/{photo}', [OperatorAdminLpdController::class, 'progressPhoto'])
                ->name('lpd.progress.photo');

            Route::get('/kegiatan/{kegiatan}/lpd/{document}/download', [OperatorAdminLpdController::class, 'download'])
                ->name('lpd.download');
        });


    // =================================================
    // ADMIN
    // =================================================

    Route::middleware(['role:admin'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::get('/dashboard', AdminDashboard::class)->name('dashboard');

            Route::get('/petugas', [AdminPetugasController::class, 'index'])
                ->name('petugas.index');

            Route::get('/pendapatan', [PendapatanController::class, 'index'])
                ->name('pendapatan.index');


            // Administrasi
            Route::redirect('/administrasi', '/admin/dashboard')
                ->name('administrasi.index');

            Route::get('/administrasi/{kegiatan}', fn (\App\Models\Kegiatan $kegiatan) =>
                redirect()->route('admin.kegiatan.show', $kegiatan)
            )->name('administrasi.show');


            // Kegiatan
            Route::get('/kegiatan', [KegiatanController::class, 'index'])
                ->name('kegiatan.index');

            Route::resource('kegiatan', KegiatanController::class)->except('index');


            // Sub Kegiatan
            Route::post('/kegiatan/{kegiatan}/sub-kegiatan', [SubKegiatanController::class, 'store'])
                ->name('kegiatan.sub-kegiatan.store');

            Route::put('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}', [SubKegiatanController::class, 'update'])
                ->name('kegiatan.sub-kegiatan.update');

            Route::delete('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}', [SubKegiatanController::class, 'destroy'])
                ->name('kegiatan.sub-kegiatan.destroy');

            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}', [SubKegiatanDashboardController::class, 'show'])
                ->name('kegiatan.sub-kegiatan.show');


            // Penugasan
            Route::get('/kegiatan/{kegiatan}/penugasan/create', [PenugasanController::class, 'create'])
                ->name('penugasan.create');

            Route::post('/kegiatan/{kegiatan}/penugasan', [PenugasanController::class, 'store'])
                ->name('penugasan.store');

            Route::get('/penugasan/{penugasan}/edit', [PenugasanController::class, 'edit'])
                ->name('penugasan.edit');

            Route::put('/penugasan/{penugasan}', [PenugasanController::class, 'update'])
                ->name('penugasan.update');

            Route::delete('/penugasan/{penugasan}', [PenugasanController::class, 'destroy'])
                ->name('penugasan.destroy');


            // LPD
            Route::get('/kegiatan/{kegiatan}/lpd', [LpdController::class, 'index'])
                ->name('lpd.index');

            Route::get('/kegiatan/{kegiatan}/lpd/progress/{progress}', [LpdController::class, 'showProgress'])
                ->name('lpd.progress.show');

            Route::get('/kegiatan/{kegiatan}/lpd/progress/{progress}/photo/{photo}', [LpdController::class, 'progressPhoto'])
                ->name('lpd.progress.photo');

            Route::get('/kegiatan/{kegiatan}/lpd/{document}/download', [LpdController::class, 'download'])
                ->name('lpd.download');

            Route::post('/kegiatan/{kegiatan}/lpd/generate/{progress}', [LpdController::class, 'generate'])
                ->name('lpd.generate');

            Route::delete('/kegiatan/{kegiatan}/lpd/{document}', [LpdController::class, 'destroy'])
                ->name('lpd.destroy');


            // Wilayah dan Progress
            Route::get('/penugasan/{penugasan}/wilayah/desa', [ProgressController::class, 'desaOptions'])
                ->name('progress.wilayah.desa');

            Route::get('/penugasan/{penugasan}/wilayah/blok-sensus', [ProgressController::class, 'blokSensusOptions'])
                ->name('progress.wilayah.blok-sensus');

            Route::get('/penugasan/{penugasan}/wilayah/desa/{desa}/sls', [ProgressController::class, 'slsOptions'])
                ->name('progress.wilayah.sls');

            Route::get('/penugasan/{penugasan}/progress/{progress}/edit', [ProgressController::class, 'edit'])
                ->name('progress.edit');

            Route::put('/penugasan/{penugasan}/progress/{progress}', [ProgressController::class, 'update'])
                ->name('progress.update');


            // Kwitansi
            Route::get('/kegiatan/{kegiatan}/kwitansi', [KwitansiController::class, 'index'])
                ->name('kwitansi.index');

            Route::get('/kegiatan/{kegiatan}/kwitansi/template', [KwitansiController::class, 'template'])
                ->name('kwitansi.template');

            Route::post('/kegiatan/{kegiatan}/kwitansi/import', [KwitansiController::class, 'import'])
                ->name('kwitansi.import');

            Route::post('/kegiatan/{kegiatan}/kwitansi/generate/{progress}', [KwitansiController::class, 'generate'])
                ->name('kwitansi.generate');


            // Monitoring
            Route::get('/kegiatan/{kegiatan}/monitoring', [MonitoringController::class, 'index'])
                ->name('monitoring.index');

            Route::get('/kegiatan/{kegiatan}/monitoring/petugas/{penugasan}', [MonitoringController::class, 'show'])
                ->name('monitoring.show');

            Route::put('/kegiatan/{kegiatan}/monitoring/detail/{detail}', [MonitoringController::class, 'updateDetail'])
                ->name('monitoring.detail.update');

            Route::get('/kegiatan/{kegiatan}/monitoring/file/{document}', [MonitoringController::class, 'file'])
                ->name('monitoring.file');

            Route::get('/kegiatan/{kegiatan}/monitoring/preview/{document}', [MonitoringController::class, 'preview'])
                ->name('monitoring.preview');


            // BAST
            Route::get('/kegiatan/{kegiatan}/bast', [BastController::class, 'index'])
                ->name('bast.index');

            Route::post('/kegiatan/{kegiatan}/bast/generate', [BastController::class, 'generate'])
                ->name('bast.generate');

            Route::get('/kegiatan/{kegiatan}/bast/{bast}/download', [BastController::class, 'download'])
                ->name('bast.download');

            // Daftar PDF honor
            Route::get('/kegiatan/{kegiatan}/daftar-honor', [DaftarHonorController::class, 'kegiatanIndex'])
                ->name('kegiatan.daftar-honor.index');

            Route::put('/kegiatan/{kegiatan}/daftar-honor', [DaftarHonorController::class, 'kegiatanUpdate'])
                ->name('kegiatan.daftar-honor.update');

            Route::get('/kegiatan/{kegiatan}/daftar-honor/pdf', [DaftarHonorController::class, 'kegiatanPdf'])
                ->name('kegiatan.daftar-honor.pdf');

            Route::get('/kegiatan/{kegiatan}/daftar-honor/rekap-pdf', [DaftarHonorController::class, 'kegiatanPdfRekap'])
                ->name('kegiatan.daftar-honor.pdf-rekap');

            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-honor', [DaftarHonorController::class, 'index'])
                ->name('daftar-honor.index');

            Route::put('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-honor', [DaftarHonorController::class, 'update'])
                ->name('daftar-honor.update');

            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-honor/pdf', [DaftarHonorController::class, 'pdf'])
                ->name('daftar-honor.pdf');


            // Perjanjian Kerja
            Route::get('/kegiatan/{kegiatan}/perjanjian', [PerjanjianKerjaController::class, 'index'])
                ->name('perjanjian.index');

            Route::post('/kegiatan/{kegiatan}/perjanjian/generate', [PerjanjianKerjaController::class, 'generate'])
                ->name('perjanjian.generate');

            Route::get('/kegiatan/{kegiatan}/perjanjian/download-semua', [PerjanjianKerjaController::class, 'downloadSemua'])
                ->name('perjanjian.download-semua');

            Route::get('/kegiatan/{kegiatan}/perjanjian/{perjanjian}/download', [PerjanjianKerjaController::class, 'download'])
                ->name('perjanjian.download');

            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-honor/rekap-pdf',[DaftarHonorController::class, 'pdfRekap'])
                ->name('daftar-honor.pdf-rekap');

            //Daftar pdf honor 
            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-honor', [DaftarHonorController::class, 'index'])
                ->name('daftar-honor.index'); 
            
            Route::put('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-honor', [DaftarHonorController::class, 'update']) 
                ->name('daftar-honor.update'); 
            
            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-honor/pdf', [DaftarHonorController::class, 'pdf']) 
                ->name('daftar-honor.pdf');


            // Perjanjian Kerja
            Route::get('/kegiatan/{kegiatan}/perjanjian', [PerjanjianKerjaController::class, 'index'])
                ->name('perjanjian.index');

            Route::post('/kegiatan/{kegiatan}/perjanjian/generate', [PerjanjianKerjaController::class, 'generate'])
                ->name('perjanjian.generate');

            Route::get('/kegiatan/{kegiatan}/perjanjian/download-semua', [PerjanjianKerjaController::class, 'downloadSemua'])
                ->name('perjanjian.download-semua');

            Route::get('/kegiatan/{kegiatan}/perjanjian/{perjanjian}/download', [PerjanjianKerjaController::class, 'download'])
                ->name('perjanjian.download');

            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-honor/rekap-pdf',[DaftarHonorController::class, 'pdfRekap'])
                ->name('daftar-honor.pdf-rekap');

            // SK Pelaksanaan: materi berasal dari Super Admin, data kegiatan dilengkapi Admin
            Route::get('/kegiatan/{kegiatan}/sk', [AdminSkPelaksanaanController::class, 'index'])->name('kegiatan.sk.index');
            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/sk/create', [AdminSkPelaksanaanController::class, 'create'])->name('kegiatan.sub-kegiatan.sk.create');
            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/sk/{sk}/edit', [AdminSkPelaksanaanController::class, 'edit'])->name('kegiatan.sub-kegiatan.sk.edit');
            Route::put('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/sk/{sk}', [AdminSkPelaksanaanController::class, 'update'])->name('kegiatan.sub-kegiatan.sk.update');
            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/sk/{sk}/pdf', [AdminSkPelaksanaanController::class, 'pdf'])->name('kegiatan.sub-kegiatan.sk.pdf');

            // Kelola Daftar Honor (khusus sub kegiatan berjenis honor)
            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-honor', [DaftarHonorController::class, 'index'])
                ->name('daftar-honor.index');

            Route::put('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-honor', [DaftarHonorController::class, 'update'])
                ->name('daftar-honor.update');

            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-honor/pdf', [DaftarHonorController::class, 'pdf'])
                ->name('daftar-honor.pdf');

            // Kelola Daftar Translok (khusus sub kegiatan berjenis translok)
            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-translok', [\App\Http\Controllers\Admin\DaftarTranslokController::class, 'index'])
                ->name('daftar-translok.index');
            Route::put('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-translok', [\App\Http\Controllers\Admin\DaftarTranslokController::class, 'update'])
                ->name('daftar-translok.update');
            Route::get('/kegiatan/{kegiatan}/sub-kegiatan/{subKegiatan}/daftar-translok/pdf', [\App\Http\Controllers\Admin\DaftarTranslokController::class, 'pdf'])
                ->name('daftar-translok.pdf');

            // Monitoring Honor
            Route::get('/kegiatan/{kegiatan}/monitoring-honor', [HonorMonitoringController::class, 'index'])
                ->name('monitoring-honor.index');

            Route::get('/kegiatan/{kegiatan}/monitoring-honor/petugas/{penugasan}', [HonorMonitoringController::class, 'show'])
                ->name('monitoring-honor.show');

            Route::get('/kegiatan/{kegiatan}/monitoring-honor/foto/{foto}', [HonorMonitoringController::class, 'foto'])
                ->name('monitoring-honor.foto');
        });


    // =================================================
    // PETUGAS
    // =================================================

    Route::middleware(['role:petugas'])
        ->prefix('petugas')
        ->name('petugas.')
        ->group(function () {

            Route::get('/dashboard', PetugasDashboard::class)->name('dashboard');

            Route::get('/kegiatan/{kegiatan}/sub-kegiatan', [PetugasSubKegiatanController::class, 'index'])
                ->name('sub-kegiatan.index');

            Route::get('/penugasan/{penugasan}/perjanjian/download', [PetugasSubKegiatanController::class, 'downloadPerjanjian'])
                ->name('perjanjian.download');

            Route::get('/penugasan/{penugasan}/bast/download', [PetugasSubKegiatanController::class, 'downloadBast'])
                ->name('bast.download');

            // Progress
            Route::get('/penugasan/{penugasan}/progress', [ProgressController::class, 'index'])
                ->name('progress.index');

            Route::get('/penugasan/{penugasan}/wilayah/desa', [ProgressController::class, 'desaOptions'])
                ->name('progress.wilayah.desa');

            Route::get('/penugasan/{penugasan}/wilayah/blok-sensus', [ProgressController::class, 'blokSensusOptions'])
                ->name('progress.wilayah.blok-sensus');

            Route::get('/penugasan/{penugasan}/wilayah/desa/{desa}/sls', [ProgressController::class, 'slsOptions'])
                ->name('progress.wilayah.sls');

            Route::get('/penugasan/{penugasan}/progress/create', [ProgressController::class, 'create'])
                ->name('progress.create');

            Route::post('/penugasan/{penugasan}/progress', [ProgressController::class, 'store'])
                ->name('progress.store');

            Route::get('/penugasan/{penugasan}/progress/{progress}/edit', [ProgressController::class, 'edit'])
                ->name('progress.edit');

            Route::put('/penugasan/{penugasan}/progress/{progress}', [ProgressController::class, 'update'])
                ->name('progress.update');

            Route::delete('/penugasan/{penugasan}/progress/{progress}', [ProgressController::class, 'destroy'])
                ->name('progress.destroy');

            Route::get('/penugasan/{penugasan}/dokumentasi/{document}', [ProgressController::class, 'documentation'])
                ->name('progress.documentation');


            // Dokumen
            Route::get('/penugasan/{penugasan}/documents', [DokumenController::class, 'index'])
                ->name('documents.index');

            Route::get('/penugasan/{penugasan}/documents/lpd/{document}', [DokumenController::class, 'lpd'])
                ->name('documents.lpd');

            Route::get('/penugasan/{penugasan}/documents/kwitansi/{document}', [DokumenController::class, 'kwitansi'])
                ->name('documents.kwitansi');

            Route::get('/penugasan/{penugasan}/documents/download/{type}', [DokumenController::class, 'download'])
                ->whereIn('type', ['lpd', 'kwitansi'])
                ->name('documents.download');


            // Progress Honor
            Route::get('/penugasan/{penugasan}/honor', [ProgressHonorController::class, 'index'])
                ->name('honor.index');

            Route::get('/penugasan/{penugasan}/honor/create', [ProgressHonorController::class, 'create'])
                ->name('honor.create');

            Route::post('/penugasan/{penugasan}/honor', [ProgressHonorController::class, 'store'])
                ->name('honor.store');

            Route::get('/penugasan/{penugasan}/honor/{progress}/edit', [ProgressHonorController::class, 'edit'])
                ->name('honor.edit');

            Route::put('/penugasan/{penugasan}/honor/{progress}', [ProgressHonorController::class, 'update'])
                ->name('honor.update');

            Route::delete('/penugasan/{penugasan}/honor/{progress}', [ProgressHonorController::class, 'destroy'])
                ->name('honor.destroy');

            Route::get('/penugasan/{penugasan}/honor/foto/{foto}', [ProgressHonorController::class, 'foto'])
                ->name('honor.foto');
        });

});