<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Mode Preview Lokal
    |--------------------------------------------------------------------------
    |
    | Hanya boleh aktif pada environment local (APP_ENV=local).
    | Guard runtime dan routing akan menolak (fail-closed) jika bernilai true
    | di luar environment local.
    |
    */
    'mock' => (bool) env('EKSKULKU_MOCK', false),

    /*
    |--------------------------------------------------------------------------
    | Tahun Ajaran Aktif
    |--------------------------------------------------------------------------
    */
    'tahun_ajaran' => (string) env('EKSKULKU_TAHUN_AJARAN', '2026/2027'),

    /*
    |--------------------------------------------------------------------------
    | Whitelist Konfigurasi Domain (Non-Rahasia)
    |--------------------------------------------------------------------------
    */
    'hari' => [
        'Senin',
        'Selasa',
        'Rabu',
        'Kamis',
        'Jumat',
        'Sabtu',
        'Minggu',
    ],

    'jenis_kelamin' => [
        'Laki-laki',
        'Perempuan',
    ],

    'jenis_tagihan' => [
        'iuran',
        'perlengkapan',
        'kegiatan',
    ],

    'metode_pembayaran' => [
        'tunai',
        'transfer',
    ],

    'tingkat_lomba' => [
        'sekolah',
        'kecamatan',
        'kota',
        'provinsi',
        'nasional',
    ],
];
