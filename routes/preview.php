<?php

use App\Http\Controllers\Preview\PreviewAuthController;
use App\Http\Controllers\Preview\PreviewDashboardController;
use App\Http\Controllers\Preview\PreviewModuleController;
use App\Support\Preview\PreviewState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    return PreviewState::viewer($request) !== null
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Route khusus lokal untuk preview (tidak ada pada routes/real.php)
Route::post('/__preview/login', [PreviewAuthController::class, 'previewLogin'])
    ->name('preview.login');
Route::post('/__preview/reset', [PreviewAuthController::class, 'reset'])
    ->name('preview.reset');

// Auth preview
Route::get('/login', [PreviewAuthController::class, 'showLogin'])
    ->name('login');
Route::post('/login', [PreviewAuthController::class, 'loginStore'])
    ->name('login.store');

Route::middleware('preview.auth')->group(function () {
    Route::post('/logout', [PreviewAuthController::class, 'logout'])
        ->name('logout');

    Route::get('/dashboard', [PreviewDashboardController::class, 'index'])
        ->name('dashboard');

    Route::post('/orang-tua/anak', [PreviewDashboardController::class, 'selectChild'])
        ->middleware('preview.role:orang_tua')
        ->name('orang-tua.anak.select');

    // Akun (Admin)
    Route::middleware('preview.role:admin')->group(function () {
        Route::get('/akun', [PreviewModuleController::class, 'index'])->defaults('module', 'akun')->name('akun.index');
        Route::get('/akun/create', [PreviewModuleController::class, 'create'])->defaults('module', 'akun')->name('akun.create');
        Route::post('/akun', [PreviewModuleController::class, 'notImplemented'])->name('akun.store');
        Route::get('/akun/{user}/edit', [PreviewModuleController::class, 'edit'])->defaults('module', 'akun')->name('akun.edit');
        Route::patch('/akun/{user}', [PreviewModuleController::class, 'notImplemented'])->name('akun.update');
    });

    // Ekstrakurikuler
    Route::get('/ekstrakurikuler', [PreviewModuleController::class, 'index'])
        ->defaults('module', 'ekstrakurikuler')
        ->name('ekstrakurikuler.index');
    Route::middleware('preview.role:admin')->group(function () {
        Route::get('/ekstrakurikuler/create', [PreviewModuleController::class, 'create'])->defaults('module', 'ekstrakurikuler')->name('ekstrakurikuler.create');
        Route::post('/ekstrakurikuler', [PreviewModuleController::class, 'notImplemented'])->name('ekstrakurikuler.store');
        Route::get('/ekstrakurikuler/{ekskul}/edit', [PreviewModuleController::class, 'edit'])->defaults('module', 'ekstrakurikuler')->name('ekstrakurikuler.edit');
        Route::patch('/ekstrakurikuler/{ekskul}', [PreviewModuleController::class, 'notImplemented'])->name('ekstrakurikuler.update');
    });

    // Pendaftaran & Anggota
    Route::get('/pendaftaran', [PreviewModuleController::class, 'index'])
        ->middleware('preview.role:admin,siswa')
        ->defaults('module', 'pendaftaran')
        ->name('pendaftaran.index');
    Route::post('/pendaftaran', [PreviewModuleController::class, 'notImplemented'])
        ->middleware('preview.role:siswa')
        ->name('pendaftaran.store');
    Route::patch('/pendaftaran/{pendaftaran}/keputusan', [PreviewModuleController::class, 'notImplemented'])
        ->middleware('preview.role:admin')
        ->name('pendaftaran.keputusan');
    Route::get('/anggota', [PreviewModuleController::class, 'index'])
        ->defaults('module', 'anggota')
        ->name('anggota.index');

    // Jadwal
    Route::get('/jadwal', [PreviewModuleController::class, 'index'])
        ->defaults('module', 'jadwal')
        ->name('jadwal.index');
    Route::middleware('preview.role:admin,pembina')->group(function () {
        Route::get('/jadwal/create', [PreviewModuleController::class, 'create'])->defaults('module', 'jadwal')->name('jadwal.create');
        Route::post('/jadwal', [PreviewModuleController::class, 'notImplemented'])->name('jadwal.store');
        Route::get('/jadwal/{jadwal}/edit', [PreviewModuleController::class, 'edit'])->defaults('module', 'jadwal')->name('jadwal.edit');
        Route::patch('/jadwal/{jadwal}', [PreviewModuleController::class, 'notImplemented'])->name('jadwal.update');
    });

    // Pengumuman
    Route::get('/pengumuman', [PreviewModuleController::class, 'index'])
        ->defaults('module', 'pengumuman')
        ->name('pengumuman.index');
    Route::middleware('preview.role:admin,pembina')->group(function () {
        Route::get('/pengumuman/create', [PreviewModuleController::class, 'create'])->defaults('module', 'pengumuman')->name('pengumuman.create');
        Route::post('/pengumuman', [PreviewModuleController::class, 'notImplemented'])->name('pengumuman.store');
        Route::get('/pengumuman/{pengumuman}/edit', [PreviewModuleController::class, 'edit'])->defaults('module', 'pengumuman')->name('pengumuman.edit');
        Route::patch('/pengumuman/{pengumuman}', [PreviewModuleController::class, 'notImplemented'])->name('pengumuman.update');
    });

    // Absensi
    Route::get('/absensi', [PreviewModuleController::class, 'index'])
        ->defaults('module', 'absensi')
        ->name('absensi.index');
    Route::post('/absensi/check-in', [PreviewModuleController::class, 'notImplemented'])
        ->middleware('preview.role:siswa')
        ->name('absensi.checkin');
    Route::post('/absensi/manual', [PreviewModuleController::class, 'notImplemented'])
        ->middleware('preview.role:pembina')
        ->name('absensi.manual');
    Route::patch('/absensi/{absensi}/verifikasi', [PreviewModuleController::class, 'notImplemented'])
        ->middleware('preview.role:pembina')
        ->name('absensi.verifikasi');

    // Tagihan & Pembayaran
    Route::get('/tagihan', [PreviewModuleController::class, 'index'])
        ->middleware('preview.role:admin,siswa,orang_tua')
        ->defaults('module', 'tagihan')
        ->name('tagihan.index');
    Route::middleware('preview.role:admin')->group(function () {
        Route::get('/tagihan/create', [PreviewModuleController::class, 'create'])->defaults('module', 'tagihan')->name('tagihan.create');
        Route::post('/tagihan', [PreviewModuleController::class, 'notImplemented'])->name('tagihan.store');
        Route::get('/tagihan/{tagihan}/edit', [PreviewModuleController::class, 'edit'])->defaults('module', 'tagihan')->name('tagihan.edit');
        Route::patch('/tagihan/{tagihan}', [PreviewModuleController::class, 'notImplemented'])->name('tagihan.update');
    });

    Route::get('/tagihan/{tagihan}/pembayaran', [PreviewModuleController::class, 'index'])
        ->middleware('preview.role:admin,siswa,orang_tua')
        ->defaults('module', 'pembayaran')
        ->name('pembayaran.index');
    Route::middleware('preview.role:admin')->group(function () {
        Route::post('/tagihan/{tagihan}/pembayaran', [PreviewModuleController::class, 'notImplemented'])->name('pembayaran.store');
        Route::patch('/pembayaran/{pembayaran}/verifikasi', [PreviewModuleController::class, 'notImplemented'])->name('pembayaran.verifikasi');
    });

    // Lomba & Prestasi
    Route::get('/lomba', [PreviewModuleController::class, 'index'])
        ->defaults('module', 'lomba')
        ->name('lomba.index');
    Route::middleware('preview.role:admin,pembina')->group(function () {
        Route::get('/lomba/create', [PreviewModuleController::class, 'create'])->defaults('module', 'lomba')->name('lomba.create');
        Route::post('/lomba', [PreviewModuleController::class, 'notImplemented'])->name('lomba.store');
        Route::get('/lomba/{lomba}/edit', [PreviewModuleController::class, 'edit'])->defaults('module', 'lomba')->name('lomba.edit');
        Route::patch('/lomba/{lomba}', [PreviewModuleController::class, 'notImplemented'])->name('lomba.update');
    });

    Route::get('/prestasi', [PreviewModuleController::class, 'index'])
        ->defaults('module', 'prestasi')
        ->name('prestasi.index');
    Route::middleware('preview.role:admin,pembina')->group(function () {
        Route::get('/prestasi/create', [PreviewModuleController::class, 'create'])->defaults('module', 'prestasi')->name('prestasi.create');
        Route::post('/prestasi', [PreviewModuleController::class, 'notImplemented'])->name('prestasi.store');
        Route::get('/prestasi/{prestasi}/edit', [PreviewModuleController::class, 'edit'])->defaults('module', 'prestasi')->name('prestasi.edit');
        Route::patch('/prestasi/{prestasi}', [PreviewModuleController::class, 'notImplemented'])->name('prestasi.update');
    });
    Route::get('/prestasi/{prestasi}/sertifikat', [PreviewModuleController::class, 'notImplemented'])
        ->name('prestasi.sertifikat');

    // Rekap
    Route::get('/rekap', [PreviewModuleController::class, 'index'])
        ->middleware('preview.role:admin,pembina')
        ->defaults('module', 'rekap')
        ->name('rekap.index');
});
