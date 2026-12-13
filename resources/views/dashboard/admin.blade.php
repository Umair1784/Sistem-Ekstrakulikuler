@extends('layouts.app')

@section('title', 'Dashboard Admin — EkskulKu')

@section('content')
    @php
        $summary = $summary ?? [];
        $statVal = static fn (string $key): mixed => array_key_exists($key, $summary) ? $summary[$key] : null;
        $statHint = static function (mixed $value, string $zeroText, string $activeText): string {
            if ($value === null) {
                return 'Ringkasan belum tersedia';
            }

            return (int) $value === 0 ? $zeroText : $activeText;
        };

        $anggotaVal = $statVal('anggota');
        $pendaftaranVal = $statVal('pendaftaran_menunggu');
        $jadwalVal = $statVal('jadwal');
        $absensiVal = $statVal('absensi');
        $prestasiVal = $statVal('prestasi');
        $tagihanVal = $statVal('tagihan_belum_lunas');

        $quickLinks = [
            [
                'label' => 'Persetujuan Pendaftaran',
                'desc' => 'Tinjau pengajuan ekstrakurikuler siswa',
                'route' => 'pendaftaran.index',
                'icon' => 'bi-journal-check',
            ],
            [
                'label' => 'Kelola Akun & Profil',
                'desc' => 'Buat dan kelola akun pengguna sekolah',
                'route' => 'akun.index',
                'icon' => 'bi-person-gear',
            ],
            [
                'label' => 'Tagihan & Pembayaran',
                'desc' => 'Kelola tagihan dan verifikasi pembayaran',
                'route' => 'tagihan.index',
                'icon' => 'bi-receipt',
            ],
            [
                'label' => 'Rekap Laporan',
                'desc' => 'Ringkasan anggota, absensi, dan prestasi',
                'route' => 'rekap.index',
                'icon' => 'bi-file-earmark-bar-graph',
            ],
        ];
    @endphp

    {{-- Hero Banner Horizontal Menyatu --}}
    <section aria-label="Sambutan dashboard admin" class="mb-3">
        <div
            class="ek-hero-banner"
            style="--ek-hero-bg: url('{{ asset('images/banner-sekolah.jpeg') }}');"
        >
            <div class="ek-hero-banner-content d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
                <div class="min-w-0">
                    <div class="ek-hero-eyebrow mb-1">
                        <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                        <span>Selamat Datang · {{ $viewer['nama'] ?? 'Administrator' }}</span>
                    </div>
                    <h1 class="ek-hero-banner-title mb-2">Dashboard Admin</h1>
                    <div class="ek-hero-accent-line" aria-hidden="true"></div>
                    <p class="ek-hero-banner-sub mb-0">
                        SMP IT Generasi Kreatif{{ !empty($tahunAjaran) ? ' · Tahun Ajaran ' . $tahunAjaran : '' }}
                    </p>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                    @if (Route::has('akun.create'))
                        <a href="{{ route('akun.create') }}" class="btn btn-ek-accent btn-sm px-3 d-inline-flex align-items-center gap-1">
                            <i class="bi bi-person-plus" aria-hidden="true"></i>
                            <span>Tambah Akun</span>
                        </a>
                    @endif
                    @if (Route::has('pendaftaran.index'))
                        <a href="{{ route('pendaftaran.index') }}" class="btn btn-outline-light btn-sm px-3 d-inline-flex align-items-center gap-1">
                            <i class="bi bi-journal-check" aria-hidden="true"></i>
                            <span>Cek Pendaftaran</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section aria-label="Ringkasan statistik admin" class="mb-3">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-2">
            <div class="col">
                <x-stat-card
                    label="Anggota Disetujui"
                    :value="$anggotaVal"
                    icon="bi-people-fill"
                    tone="midnight"
                    :href="Route::has('anggota.index') ? route('anggota.index') : null"
                    :hint="$statHint($anggotaVal, 'Belum ada anggota aktif', 'Lihat daftar anggota')"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Pendaftaran Menunggu"
                    :value="$pendaftaranVal"
                    icon="bi-hourglass-split"
                    tone="warning"
                    :href="Route::has('pendaftaran.index') ? route('pendaftaran.index') : null"
                    :hint="$statHint($pendaftaranVal, 'Tidak ada antrean persetujuan', 'Perlu keputusan Admin')"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Jadwal Mingguan"
                    :value="$jadwalVal"
                    icon="bi-calendar-week"
                    tone="primary"
                    :href="Route::has('jadwal.index') ? route('jadwal.index') : null"
                    :hint="$statHint($jadwalVal, 'Belum ada jadwal aktif', 'Lihat jadwal kegiatan')"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Catatan Absensi"
                    :value="$absensiVal"
                    icon="bi-clipboard-check"
                    tone="success"
                    :href="Route::has('absensi.index') ? route('absensi.index') : null"
                    :hint="$statHint($absensiVal, 'Belum ada catatan absensi', 'Pantau rekap kehadiran')"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Prestasi Tercatat"
                    :value="$prestasiVal"
                    icon="bi-trophy-fill"
                    tone="accent"
                    :href="Route::has('prestasi.index') ? route('prestasi.index') : null"
                    :hint="$statHint($prestasiVal, 'Belum ada prestasi tercatat', 'Lihat daftar prestasi')"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Tagihan Belum Lunas"
                    :value="$tagihanVal"
                    icon="bi-receipt"
                    tone="danger"
                    :href="Route::has('tagihan.index') ? route('tagihan.index') : null"
                    :hint="$statHint($tagihanVal, 'Tidak ada tunggakan aktif', 'Kelola tagihan & verifikasi')"
                />
            </div>
        </div>
    </section>

    <section aria-label="Akses cepat admin">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h2 class="ek-dashboard-section-title mb-0">Akses Cepat</h2>
            <span class="small" style="color: var(--ek-text-muted);">Modul prioritas Admin</span>
        </div>

        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-2">
            @foreach ($quickLinks as $item)
                @if (Route::has($item['route']))
                    <div class="col">
                        <a href="{{ route($item['route']) }}" class="ek-quick-action">
                            <span class="ek-quick-action-icon" aria-hidden="true">
                                <i class="bi {{ $item['icon'] }}"></i>
                            </span>
                            <span class="ek-quick-action-body min-w-0 flex-grow-1">
                                <span class="d-block fw-semibold small ek-heading text-truncate">{{ $item['label'] }}</span>
                                <span class="d-block text-truncate" style="font-size: 0.78rem; color: var(--ek-text-muted);">
                                    {{ $item['desc'] }}
                                </span>
                            </span>
                            <i class="bi bi-chevron-right small ek-quick-action-arrow flex-shrink-0" aria-hidden="true"></i>
                        </a>
                    </div>
                @endif
            @endforeach
        </div>
    </section>
@endsection
