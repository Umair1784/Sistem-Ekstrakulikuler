<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\TagihanController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EkstrakurikulerController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\LombaController;
use App\Http\Controllers\PrestasiController;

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
    Route::get('/ekstrakurikuler', [EkstrakurikulerController::class, 'index'])
        ->name('ekstrakurikuler.index');

    Route::middleware('role:admin')->group(function () {
        Route::get('/ekstrakurikuler/create', [EkstrakurikulerController::class, 'create'])
            ->name('ekstrakurikuler.create');

        Route::post('/ekstrakurikuler', [EkstrakurikulerController::class, 'store'])
            ->name('ekstrakurikuler.store');

        Route::get('/ekstrakurikuler/{ekskul}/edit', [EkstrakurikulerController::class, 'edit'])
            ->name('ekstrakurikuler.edit');

        Route::patch('/ekstrakurikuler/{ekskul}', [EkstrakurikulerController::class, 'update'])
            ->name('ekstrakurikuler.update');
    });

        // Pendaftaran & Anggota
    Route::get('/pendaftaran', [PendaftaranController::class, 'index'])
        ->middleware('role:admin,siswa')
        ->name('pendaftaran.index');

    Route::post('/pendaftaran', [PendaftaranController::class, 'store'])
        ->middleware('role:siswa')
        ->name('pendaftaran.store');

    Route::patch('/pendaftaran/{pendaftaran}/keputusan', [PendaftaranController::class, 'decide'])
        ->middleware('role:admin')
        ->name('pendaftaran.keputusan');

    Route::get('/anggota', [AnggotaController::class, 'index'])->name('anggota.index');

    // Jadwal
    Route::get('/jadwal', [JadwalController::class, 'index'])
        ->name('jadwal.index');

    Route::middleware('role:admin,pembina')->group(function () {
    Route::get('/jadwal/create', [JadwalController::class, 'create'])
        ->name('jadwal.create');

    Route::post('/jadwal', [JadwalController::class, 'store'])
        ->name('jadwal.store');

    Route::get('/jadwal/{jadwal}/edit', [JadwalController::class, 'edit'])
        ->name('jadwal.edit');

    Route::patch('/jadwal/{jadwal}', [JadwalController::class, 'update'])
        ->name('jadwal.update');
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
    Route::get('/absensi', [AbsensiController::class, 'index'])
        ->name('absensi.index');

    Route::post('/absensi/check-in', [AbsensiController::class, 'checkIn'])
        ->middleware('role:siswa')
        ->name('absensi.checkin');

    Route::post('/absensi/manual', [AbsensiController::class, 'manual'])
        ->middleware('role:pembina')
        ->name('absensi.manual');

    Route::patch('/absensi/{absensi}/verifikasi', [AbsensiController::class, 'verify'])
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
    Route::get('/lomba', [LombaController::class, 'index'])
        ->name('lomba.index');

    Route::middleware('role:admin,pembina')->group(function () {
        Route::get('/lomba/create', [LombaController::class, 'create'])
            ->name('lomba.create');

        Route::post('/lomba', [LombaController::class, 'store'])
            ->name('lomba.store');

        Route::get('/lomba/{lomba}/edit', [LombaController::class, 'edit'])
            ->name('lomba.edit');

        Route::patch('/lomba/{lomba}', [LombaController::class, 'update'])
            ->name('lomba.update');
    });

    Route::get('/prestasi', [PrestasiController::class, 'index'])
        ->name('prestasi.index');

    Route::middleware('role:admin,pembina')->group(function () {
        Route::get('/prestasi/create', [PrestasiController::class, 'create'])
            ->name('prestasi.create');

        Route::post('/prestasi', [PrestasiController::class, 'store'])
            ->name('prestasi.store');

        Route::get('/prestasi/{prestasi}/edit', [PrestasiController::class, 'edit'])
            ->name('prestasi.edit');

        Route::patch('/prestasi/{prestasi}', [PrestasiController::class, 'update'])
            ->name('prestasi.update');
    });

    Route::get('/prestasi/{prestasi}/sertifikat', [PrestasiController::class, 'sertifikat'])
        ->name('prestasi.sertifikat');

    // Rekap
    Route::get('/rekap', [RekapController::class, 'index'])
        ->middleware('role:admin,pembina')
        ->name('rekap.index');
});
