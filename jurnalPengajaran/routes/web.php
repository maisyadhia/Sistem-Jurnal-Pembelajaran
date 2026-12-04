<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HumasMonitoringController;
use App\Http\Controllers\GuruJurnalController;
use App\Http\Controllers\GuruDashboardController;
use App\Http\Controllers\Admin\DataMasterController;
use App\Http\Controllers\Admin\GuruController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\MapelController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\SiswaController;
use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Admin\KenaikanKelasController;
use App\Http\Controllers\Admin\NilaiAsatController;
use App\Http\Controllers\Admin\HariLiburController;

// ============ GUEST ROUTES ============
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);

// ============ ROUTES UNTUK SEMUA ROLE (AUTHENTICATED) ============
Route::middleware(['auth.session'])->group(function () {
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });
    
    Route::get('/dashboard', function () {
        $role = session('user_role');
        
        // Konversi humas ke admin
        if ($role === 'humas') {
            $role = 'admin';
        }
        
        if ($role === 'admin') {
            return redirect()->route('monitoring');
        } elseif ($role === 'guru') {
            return redirect()->route('guru.dashboard');
        } elseif ($role === 'parent') {
            return redirect()->route('dashboard.timeline');
        }
        
        return redirect()->route('login');
    })->name('dashboard');
});

// ============ ADMIN ROUTES (HANYA admin) ============
Route::middleware(['auth.session', 'role:admin'])->prefix('admin')->group(function () {
    
    // ====== PROFIL ADMIN ======
    Route::get('/admin/profile', [App\Http\Controllers\Admin\ProfileController::class, 'index'])->name('admin.profile');
    Route::post('/admin/profile/password', [App\Http\Controllers\Admin\ProfileController::class, 'updatePassword'])->name('admin.profile.password');

    // ====== MONITORING ======
    Route::get('/monitoring', [HumasMonitoringController::class, 'index'])->name('monitoring');

    // ====== REVIEW JURNAL ======
    Route::patch('/monitoring/jurnal/{id}/review', [HumasMonitoringController::class, 'reviewJurnal'])->name('monitoring.jurnal.review');
    
    // ====== DATA MASTER ======
    Route::get('/data-master', [DataMasterController::class, 'index'])->name('data-master');

    // ====== DATA MASTER KENAIKAN KELAS ======
    Route::prefix('data-master/kenaikan-kelas')->group(function () {
        Route::get('/', [KenaikanKelasController::class, 'index'])->name('kenaikan-kelas.index');
        Route::post('/proses', [KenaikanKelasController::class, 'proses'])->name('kenaikan-kelas.proses');
        Route::post('/{id}/tinggal-kelas', [KenaikanKelasController::class, 'tinggalKelas'])->name('kenaikan-kelas.tinggal');
        Route::post('/{id}/lulus', [KenaikanKelasController::class, 'luluskan'])->name('kenaikan-kelas.lulus');
        Route::post('/{id}/pindah', [KenaikanKelasController::class, 'pindah'])->name('kenaikan-kelas.pindah');
        Route::post('/{id}/batalkan', [KenaikanKelasController::class, 'batalkanStatus'])->name('kenaikan-kelas.batalkan');
        Route::post('/bagi-nilai', [KenaikanKelasController::class, 'bagiKelasBerdasarkanNilai'])->name('kenaikan-kelas.bagi-nilai');
    });

    Route::prefix('data-master/nilai-asat')->group(function () {
        Route::get('/', [NilaiAsatController::class, 'index'])->name('nilai-asat.index');
        Route::post('/import', [NilaiAsatController::class, 'import'])->name('nilai-asat.import');
        Route::get('/template', [NilaiAsatController::class, 'downloadTemplate'])->name('nilai-asat.template');
        Route::get('/export', [NilaiAsatController::class, 'export'])->name('nilai-asat.export');
        Route::delete('/{id}', [NilaiAsatController::class, 'destroy'])->name('nilai-asat.destroy');
    });
    
    // ====== GURU CRUD ======
    Route::prefix('data-master/guru')->group(function () {
        Route::get('/', [GuruController::class, 'index'])->name('data-master.guru');
        Route::get('/create', [GuruController::class, 'create'])->name('data-master.guru.create');
        Route::post('/', [GuruController::class, 'store'])->name('data-master.guru.store');
        Route::get('/{id}/edit', [GuruController::class, 'edit'])->name('data-master.guru.edit');
        Route::put('/{id}', [GuruController::class, 'update'])->name('data-master.guru.update');
        Route::delete('/{id}', [GuruController::class, 'destroy'])->name('data-master.guru.destroy');
        Route::patch('/{id}/toggle-aktif', [GuruController::class, 'toggleAktif'])->name('data-master.guru.toggle-aktif');  
        Route::get('/download-template', [GuruController::class, 'downloadTemplate'])->name('data-master.guru.download-template');  
    });
    
    // ====== SISWA CRUD ======
    Route::prefix('data-master/siswa')->group(function () {
        Route::get('/', [SiswaController::class, 'index'])->name('data-master.siswa');
        Route::get('/create', [SiswaController::class, 'create'])->name('data-master.siswa.create');
        Route::post('/', [SiswaController::class, 'store'])->name('data-master.siswa.store');
        Route::get('/{id}/edit', [SiswaController::class, 'edit'])->name('data-master.siswa.edit');
        Route::put('/{id}', [SiswaController::class, 'update'])->name('data-master.siswa.update');
        Route::delete('/{id}', [SiswaController::class, 'destroy'])->name('data-master.siswa.destroy');
    });
    
    Route::get('/data-master/siswa/export-gender', 
        [SiswaController::class, 'exportGender'])->name('data-master.siswa.export-gender'
    );

    // ====== KELAS CRUD ======
    Route::prefix('data-master/kelas')->group(function () {
        Route::get('/', [KelasController::class, 'index'])->name('data-master.kelas');
        Route::get('/create', [KelasController::class, 'create'])->name('data-master.kelas.create');
        Route::post('/', [KelasController::class, 'store'])->name('data-master.kelas.store');
        Route::get('/{id}/edit', [KelasController::class, 'edit'])->name('data-master.kelas.edit');
        Route::put('/{id}', [KelasController::class, 'update'])->name('data-master.kelas.update');
        Route::delete('/{id}', [KelasController::class, 'destroy'])->name('data-master.kelas.destroy');
    });
    
    // ====== MAPEL CRUD ======
    Route::prefix('data-master/mapel')->group(function () {
        Route::get('/', [MapelController::class, 'index'])->name('data-master.mapel');
        Route::get('/create', [MapelController::class, 'create'])->name('data-master.mapel.create');
        Route::post('/', [MapelController::class, 'store'])->name('data-master.mapel.store');
        Route::get('/{id}/edit', [MapelController::class, 'edit'])->name('data-master.mapel.edit');
        Route::put('/{id}', [MapelController::class, 'update'])->name('data-master.mapel.update');
        Route::delete('/{id}', [MapelController::class, 'destroy'])->name('data-master.mapel.destroy');
    });
    
    // ====== JADWAL CRUD ======
    Route::prefix('data-master/jadwal')->group(function () {
        Route::get('/', [JadwalController::class, 'index'])->name('data-master.jadwal');
        Route::get('/create', [JadwalController::class, 'create'])->name('data-master.jadwal.create');
        Route::post('/', [JadwalController::class, 'store'])->name('data-master.jadwal.store');
        Route::get('/{id}/edit', [JadwalController::class, 'edit'])->name('data-master.jadwal.edit');
        Route::put('/{id}', [JadwalController::class, 'update'])->name('data-master.jadwal.update');
        Route::delete('/{id}', [JadwalController::class, 'destroy'])->name('data-master.jadwal.destroy');
        Route::post('/duplikat', [JadwalController::class, 'duplikat'])->name('data-master.jadwal.duplikat');
    });
    
    // ====== ADMIN LOGS ======
    Route::prefix('logs')->group(function () {
        Route::get('/', [LogController::class, 'index'])->name('admin.logs');
        Route::get('/{id}', [LogController::class, 'show'])->name('admin.logs.show');
        Route::delete('/clear', [LogController::class, 'clear'])->name('admin.logs.clear');
    });
    
    // ====== LAPORAN ======
    Route::get('/laporan', [HumasMonitoringController::class, 'laporanIndex'])->name('laporan.index');
    Route::get('/report/export', [HumasMonitoringController::class, 'exportReport'])->name('report.export');
    Route::get('/cetak-pdf', [HumasMonitoringController::class, 'cetakPdf'])->name('laporan.cetak-pdf');

    // ====== IMPORT / EXPORT ======
    Route::prefix('data-master/import')->group(function () {
        Route::post('/guru', [DataMasterController::class, 'importGuru'])->name('data-master.import.guru');
        Route::post('/siswa', [DataMasterController::class, 'importSiswa'])->name('data-master.import.siswa');
        Route::post('/kelas', [DataMasterController::class, 'importKelas'])->name('data-master.import.kelas');
        Route::post('/mapel', [DataMasterController::class, 'importMapel'])->name('data-master.import.mapel');
        Route::post('/jadwal', [DataMasterController::class, 'importJadwal'])->name('data-master.import.jadwal');
    });

    Route::prefix('data-master/export')->group(function () {
        Route::get('/guru', [DataMasterController::class, 'exportGuru'])->name('data-master.export.guru');
        Route::get('/siswa', [DataMasterController::class, 'exportSiswa'])->name('data-master.export.siswa');
        Route::get('/kelas', [DataMasterController::class, 'exportKelas'])->name('data-master.export.kelas');
        Route::get('/mapel', [DataMasterController::class, 'exportMapel'])->name('data-master.export.mapel');
        Route::get('/jadwal', [DataMasterController::class, 'exportJadwal'])->name('data-master.export.jadwal');
    });

    Route::prefix('data-master/hari-libur')->group(function () {
        Route::get('/', [HariLiburController::class, 'index'])->name('hari-libur.index');
        Route::post('/sync', [HariLiburController::class, 'sync'])->name('hari-libur.sync');
        Route::delete('/{id}', [HariLiburController::class, 'destroy'])->name('hari-libur.destroy');
        Route::post('/manual', [HariLiburController::class, 'storeManual'])->name('hari-libur.store-manual');
    });
});

// ============ REMIND TEACHER ============
Route::post('/remind-teacher', [HumasMonitoringController::class, 'remindTeacher'])->name('remind-teacher');

// ============ NOTIFICATION ============
Route::post('/notification/read/{id}', [NotificationController::class, 'markAsRead'])->name('notification.read');
Route::post('/notification/read/all', [NotificationController::class, 'markAllAsRead'])->name('notification.read.all');

// ============ GURU ROUTES ============
Route::middleware(['auth.session', 'role:guru'])->prefix('guru')->group(function () {
    Route::get('/dashboard', [GuruDashboardController::class, 'dashboard'])->name('guru.dashboard');
    Route::get('/pilih-sesi', [GuruDashboardController::class, 'index'])->name('guru.pilih.sesi');
    Route::get('/jurnal/export-excel', [GuruDashboardController::class, 'exportExcel'])->name('guru.jurnal.export');
    
    // ====== FITUR PDF PREVIEW & EXPORT TEMPLATE ======
    Route::get('/jurnal/preview-pdf', [GuruDashboardController::class, 'previewPdf'])->name('guru.jurnal.preview-pdf');
    Route::get('/jurnal/export-pdf', [GuruDashboardController::class, 'exportPdf'])->name('guru.jurnal.export-pdf');

    // ====== FITUR EDIT JURNAL ======
    Route::get('/jurnal/{id}/edit', [GuruJurnalController::class, 'edit'])->name('guru.jurnal.edit');
    Route::put('/jurnal/{id}', [GuruJurnalController::class, 'update'])->name('guru.jurnal.update');

    // ====== FITUR INPUT JURNAL ======
    Route::get('/jurnal/{kelas_id}/{mapel_id}', [GuruJurnalController::class, 'index'])->name('guru.jurnal.form');
    Route::post('/jurnal', [GuruJurnalController::class, 'store'])->name('guru.jurnal.store');

   // Route Profil
    Route::get('/profile', [GuruDashboardController::class, 'editProfile'])->name('guru.profile.edit');
    Route::put('/profile/update', [GuruDashboardController::class, 'updateProfile'])->name('guru.profile.update');
});

// ============ PARENT ROUTES ============
Route::middleware(['auth.session', 'role:parent'])->prefix('parent')->group(function () {
    Route::get('/dashboard/timeline', [DashboardController::class, 'timeline'])->name('dashboard.timeline');
});

// ============ LOGOUT ============
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');