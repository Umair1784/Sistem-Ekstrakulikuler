<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\TagihanController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

$unimplemented = static function () {
    abort(503, 'Modul real belum diimplementasikan.');
};

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Auth real
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'loginStore'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'account.active'])->group(function () use ($unimplemented) {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('/orang-tua/anak', [DashboardController::class, 'selectChild'])
        ->middleware('role:orang_tua')
        ->name('orang-tua.anak.select');

    // Akun (Admin)
    Route::middleware('role:admin')->group(function () {
        Route::get('/akun', [AccountController::class, 'index'])->name('akun.index');
        Route::get('/akun/create', [AccountController::class, 'create'])->name('akun.create');
        Route::post('/akun', [AccountController::class, 'store'])->name('akun.store');
        Route::get('/akun/{user}/edit', [AccountController::class, 'edit'])->name('akun.edit');
        Route::patch('/akun/{user}', [AccountController::class, 'update'])->name('akun.update');
    });

    // Ekstrakurikuler
    Route::get('/ekstrakurikuler', $unimplemented)->name('ekstrakurikuler.index');
    Route::middleware('role:admin')->group(function () use ($unimplemented) {
        Route::get('/ekstrakurikuler/create', $unimplemented)->name('ekstrakurikuler.create');
        Route::post('/ekstrakurikuler', $unimplemented)->name('ekstrakurikuler.store');
        Route::get('/ekstrakurikuler/{ekskul}/edit', $unimplemented)->name('ekstrakurikuler.edit');
        Route::patch('/ekstrakurikuler/{ekskul}', $unimplemented)->name('ekstrakurikuler.update');
    });

    // Pendaftaran & Anggota
    Route::get('/pendaftaran', $unimplemented)
        ->middleware('role:admin,siswa')
        ->name('pendaftaran.index');
    Route::post('/pendaftaran', $unimplemented)
        ->middleware('role:siswa')
        ->name('pendaftaran.store');
    Route::patch('/pendaftaran/{pendaftaran}/keputusan', $unimplemented)
        ->middleware('role:admin')
        ->name('pendaftaran.keputusan');
    Route::get('/anggota', $unimplemented)->name('anggota.index');

    // Jadwal
    Route::get('/jadwal', $unimplemented)->name('jadwal.index');
    Route::middleware('role:admin,pembina')->group(function () use ($unimplemented) {
        Route::get('/jadwal/create', $unimplemented)->name('jadwal.create');
        Route::post('/jadwal', $unimplemented)->name('jadwal.store');
        Route::get('/jadwal/{jadwal}/edit', $unimplemented)->name('jadwal.edit');
        Route::patch('/jadwal/{jadwal}', $unimplemented)->name('jadwal.update');
    });

    // Pengumuman
    Route::get('/pengumuman', [PengumumanController::class, 'index'])->name('pengumuman.index');
    Route::middleware('role:admin,pembina')->group(function () {
        Route::get('/pengumuman/create', [PengumumanController::class, 'create'])->name('pengumuman.create');
        Route::post('/pengumuman', [PengumumanController::class, 'store'])->name('pengumuman.store');
        Route::get('/pengumuman/{pengumuman}/edit', [PengumumanController::class, 'edit'])->name('pengumuman.edit');
        Route::patch('/pengumuman/{pengumuman}', [PengumumanController::class, 'update'])->name('pengumuman.update');
    });

    // Absensi
    Route::get('/absensi', $unimplemented)->name('absensi.index');
    Route::post('/absensi/check-in', $unimplemented)
        ->middleware('role:siswa')
        ->name('absensi.checkin');
    Route::post('/absensi/manual', $unimplemented)
        ->middleware('role:pembina')
        ->name('absensi.manual');
    Route::patch('/absensi/{absensi}/verifikasi', $unimplemented)
        ->middleware('role:pembina')
        ->name('absensi.verifikasi');

    // Tagihan & Pembayaran
    Route::get('/tagihan', [TagihanController::class, 'index'])
        ->middleware('role:admin,siswa,orang_tua')
        ->name('tagihan.index');
    Route::middleware('role:admin')->group(function () {
        Route::get('/tagihan/create', [TagihanController::class, 'create'])->name('tagihan.create');
        Route::post('/tagihan', [TagihanController::class, 'store'])->name('tagihan.store');
        Route::get('/tagihan/{tagihan}/edit', [TagihanController::class, 'edit'])->name('tagihan.edit');
        Route::patch('/tagihan/{tagihan}', [TagihanController::class, 'update'])->name('tagihan.update');
    });

    Route::get('/tagihan/{tagihan}/pembayaran', [PembayaranController::class, 'index'])
        ->middleware('role:admin,siswa,orang_tua')
        ->name('pembayaran.index');
    Route::middleware('role:admin')->group(function () {
        Route::post('/tagihan/{tagihan}/pembayaran', [PembayaranController::class, 'store'])->name('pembayaran.store');
        Route::patch('/pembayaran/{pembayaran}/verifikasi', [PembayaranController::class, 'verifikasi'])->name('pembayaran.verifikasi');
    });

    // Lomba & Prestasi
    Route::get('/lomba', $unimplemented)->name('lomba.index');
    Route::middleware('role:admin,pembina')->group(function () use ($unimplemented) {
        Route::get('/lomba/create', $unimplemented)->name('lomba.create');
        Route::post('/lomba', $unimplemented)->name('lomba.store');
        Route::get('/lomba/{lomba}/edit', $unimplemented)->name('lomba.edit');
        Route::patch('/lomba/{lomba}', $unimplemented)->name('lomba.update');
    });

    Route::get('/prestasi', $unimplemented)->name('prestasi.index');
    Route::middleware('role:admin,pembina')->group(function () use ($unimplemented) {
        Route::get('/prestasi/create', $unimplemented)->name('prestasi.create');
        Route::post('/prestasi', $unimplemented)->name('prestasi.store');
        Route::get('/prestasi/{prestasi}/edit', $unimplemented)->name('prestasi.edit');
        Route::patch('/prestasi/{prestasi}', $unimplemented)->name('prestasi.update');
    });
    Route::get('/prestasi/{prestasi}/sertifikat', $unimplemented)->name('prestasi.sertifikat');

    // Rekap
    Route::get('/rekap', [RekapController::class, 'index'])
        ->middleware('role:admin,pembina')
        ->name('rekap.index');
});
