@extends('layouts.app')

@section('title', 'Dashboard Siswa — EkskulKu')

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
                'label' => 'Katalog Ekstrakurikuler',
                'desc' => 'Jelajahi ekstrakurikuler, visi, misi, dan pembina',
                'route' => 'ekstrakurikuler.index',
                'icon' => 'bi-grid-1x2',
            ],
            [
                'label' => 'Pendaftaran Saya',
                'desc' => 'Ajukan ekskul baru dan cek status persetujuan',
                'route' => 'pendaftaran.index',
                'icon' => 'bi-journal-plus',
            ],
            [
                'label' => 'Check-in & Absensi',
                'desc' => 'Lakukan check-in latihan dan pantau kehadiran',
                'route' => 'absensi.index',
                'icon' => 'bi-clipboard-check',
            ],
            [
                'label' => 'Tagihan & Pembayaran',
                'desc' => 'Lihat rincian tagihan iuran (hanya baca)',
                'route' => 'tagihan.index',
                'icon' => 'bi-receipt',
            ],
        ];
    @endphp

    {{-- Hero Banner Horizontal Menyatu --}}
    <section aria-label="Sambutan dashboard siswa" class="mb-3">
        <div
            class="ek-hero-banner"
            style="--ek-hero-bg: url('{{ asset('images/banner-siswa.png') }}');"
        >
            <div class="ek-hero-banner-content d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
                <div class="min-w-0">
                    <div class="ek-hero-eyebrow mb-1">
                        <i class="bi bi-mortarboard me-1" aria-hidden="true"></i>
                        <span>Selamat Datang · {{ $viewer['nama'] ?? 'Siswa' }}</span>
                    </div>
                    <h1 class="ek-hero-banner-title mb-2">Dashboard Siswa</h1>
                    <div class="ek-hero-accent-line" aria-hidden="true"></div>
                    <p class="ek-hero-banner-sub mb-0">
                        SMP IT Generasi Kreatif{{ !empty($tahunAjaran) ? ' · Tahun Ajaran ' . $tahunAjaran : '' }}
                    </p>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                    @if (Route::has('pendaftaran.index'))
                        <a href="{{ route('pendaftaran.index') }}" class="btn btn-ek-accent btn-sm px-3 d-inline-flex align-items-center gap-1">
                            <i class="bi bi-journal-plus" aria-hidden="true"></i>
                            <span>Daftar Ekskul</span>
                        </a>
                    @endif
                    @if (Route::has('absensi.index'))
                        <a href="{{ route('absensi.index') }}" class="btn btn-outline-light btn-sm px-3 d-inline-flex align-items-center gap-1">
                            <i class="bi bi-clipboard-check" aria-hidden="true"></i>
                            <span>Check-in Absensi</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section aria-label="Ringkasan statistik siswa" class="mb-3">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-2">
            <div class="col">
                <x-stat-card
                    label="Keanggotaan Aktif"
                    :value="$anggotaVal"
                    icon="bi-people-fill"
                    tone="midnight"
                    :href="Route::has('anggota.index') ? route('anggota.index') : null"
                    :hint="$statHint($anggotaVal, 'Belum tergabung di ekskul', 'Lihat keanggotaan saya')"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Pendaftaran Menunggu"
                    :value="$pendaftaranVal"
                    icon="bi-hourglass-split"
                    tone="warning"
                    :href="Route::has('pendaftaran.index') ? route('pendaftaran.index') : null"
                    :hint="$statHint($pendaftaranVal, 'Tidak ada pengajuan menunggu', 'Pantau status pendaftaran')"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Jadwal Kegiatan"
                    :value="$jadwalVal"
                    icon="bi-calendar-week"
                    tone="primary"
                    :href="Route::has('jadwal.index') ? route('jadwal.index') : null"
                    :hint="$statHint($jadwalVal, 'Belum ada jadwal aktif', 'Lihat jadwal latihan')"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Riwayat Absensi"
                    :value="$absensiVal"
                    icon="bi-clipboard-check"
                    tone="success"
                    :href="Route::has('absensi.index') ? route('absensi.index') : null"
                    :hint="$statHint($absensiVal, 'Belum ada catatan absensi', 'Lihat & lakukan check-in')"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Prestasi Tercatat"
                    :value="$prestasiVal"
                    icon="bi-trophy-fill"
                    tone="accent"
                    :href="Route::has('prestasi.index') ? route('prestasi.index') : null"
                    :hint="$statHint($prestasiVal, 'Belum ada prestasi tercatat', 'Lihat riwayat prestasi')"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Tagihan Belum Lunas"
                    :value="$tagihanVal"
                    icon="bi-receipt"
                    tone="danger"
                    :href="Route::has('tagihan.index') ? route('tagihan.index') : null"
                    :hint="$statHint($tagihanVal, 'Tidak ada tagihan tertunggak', 'Lihat rincian tagihan')"
                />
            </div>
        </div>
    </section>

    <section aria-label="Akses cepat siswa">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h2 class="ek-dashboard-section-title mb-0">Akses Cepat</h2>
            <span class="small" style="color: var(--ek-text-muted);">Maksimal 2 keanggotaan aktif per tahun ajaran</span>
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
