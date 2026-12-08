<?php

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

// Auth real (kerangka kontrak)
Route::get('/login', $unimplemented)->name('login');
Route::post('/login', $unimplemented)->name('login.store');

Route::middleware('auth')->group(function () use ($unimplemented) {
    Route::post('/logout', $unimplemented)->name('logout');
    Route::get('/dashboard', $unimplemented)->name('dashboard');
    Route::post('/orang-tua/anak', $unimplemented)->name('orang-tua.anak.select');

    // Akun
    Route::get('/akun', $unimplemented)->name('akun.index');
    Route::get('/akun/create', $unimplemented)->name('akun.create');
    Route::post('/akun', $unimplemented)->name('akun.store');
    Route::get('/akun/{user}/edit', $unimplemented)->name('akun.edit');
    Route::patch('/akun/{user}', $unimplemented)->name('akun.update');

    // Ekstrakurikuler
    Route::get('/ekstrakurikuler', $unimplemented)->name('ekstrakurikuler.index');
    Route::get('/ekstrakurikuler/create', $unimplemented)->name('ekstrakurikuler.create');
    Route::post('/ekstrakurikuler', $unimplemented)->name('ekstrakurikuler.store');
    Route::get('/ekstrakurikuler/{ekskul}/edit', $unimplemented)->name('ekstrakurikuler.edit');
    Route::patch('/ekstrakurikuler/{ekskul}', $unimplemented)->name('ekstrakurikuler.update');

    // Pendaftaran & Anggota
    Route::get('/pendaftaran', $unimplemented)->name('pendaftaran.index');
    Route::post('/pendaftaran', $unimplemented)->name('pendaftaran.store');
    Route::patch('/pendaftaran/{pendaftaran}/keputusan', $unimplemented)->name('pendaftaran.keputusan');
    Route::get('/anggota', $unimplemented)->name('anggota.index');

    // Jadwal
    Route::get('/jadwal', $unimplemented)->name('jadwal.index');
    Route::get('/jadwal/create', $unimplemented)->name('jadwal.create');
    Route::post('/jadwal', $unimplemented)->name('jadwal.store');
    Route::get('/jadwal/{jadwal}/edit', $unimplemented)->name('jadwal.edit');
    Route::patch('/jadwal/{jadwal}', $unimplemented)->name('jadwal.update');

    // Pengumuman
    Route::get('/pengumuman', $unimplemented)->name('pengumuman.index');
    Route::get('/pengumuman/create', $unimplemented)->name('pengumuman.create');
    Route::post('/pengumuman', $unimplemented)->name('pengumuman.store');
    Route::get('/pengumuman/{pengumuman}/edit', $unimplemented)->name('pengumuman.edit');
    Route::patch('/pengumuman/{pengumuman}', $unimplemented)->name('pengumuman.update');

    // Absensi
    Route::get('/absensi', $unimplemented)->name('absensi.index');
    Route::post('/absensi/check-in', $unimplemented)->name('absensi.checkin');
    Route::post('/absensi/manual', $unimplemented)->name('absensi.manual');
    Route::patch('/absensi/{absensi}/verifikasi', $unimplemented)->name('absensi.verifikasi');

    // Tagihan & Pembayaran
    Route::get('/tagihan', $unimplemented)->name('tagihan.index');
    Route::get('/tagihan/create', $unimplemented)->name('tagihan.create');
    Route::post('/tagihan', $unimplemented)->name('tagihan.store');
    Route::get('/tagihan/{tagihan}/edit', $unimplemented)->name('tagihan.edit');
    Route::patch('/tagihan/{tagihan}', $unimplemented)->name('tagihan.update');
    Route::get('/tagihan/{tagihan}/pembayaran', $unimplemented)->name('pembayaran.index');
    Route::post('/tagihan/{tagihan}/pembayaran', $unimplemented)->name('pembayaran.store');
    Route::patch('/pembayaran/{pembayaran}/verifikasi', $unimplemented)->name('pembayaran.verifikasi');

    // Lomba & Prestasi
    Route::get('/lomba', $unimplemented)->name('lomba.index');
    Route::get('/lomba/create', $unimplemented)->name('lomba.create');
    Route::post('/lomba', $unimplemented)->name('lomba.store');
    Route::get('/lomba/{lomba}/edit', $unimplemented)->name('lomba.edit');
    Route::patch('/lomba/{lomba}', $unimplemented)->name('lomba.update');
    Route::get('/prestasi', $unimplemented)->name('prestasi.index');
    Route::get('/prestasi/create', $unimplemented)->name('prestasi.create');
    Route::post('/prestasi', $unimplemented)->name('prestasi.store');
    Route::get('/prestasi/{prestasi}/edit', $unimplemented)->name('prestasi.edit');
    Route::patch('/prestasi/{prestasi}', $unimplemented)->name('prestasi.update');
    Route::get('/prestasi/{prestasi}/sertifikat', $unimplemented)->name('prestasi.sertifikat');

    // Rekap
    Route::get('/rekap', $unimplemented)->name('rekap.index');
});
