@extends('layouts.app')

@section('title', 'Dashboard Pembina — EkskulKu')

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
        $jadwalVal = $statVal('jadwal');
        $absensiVal = $statVal('absensi');
        $prestasiVal = $statVal('prestasi');

        $quickLinks = [
            [
                'label' => 'Verifikasi & Absensi Manual',
                'desc' => 'Verifikasi check-in dan input kehadiran siswa',
                'route' => 'absensi.index',
                'icon' => 'bi-clipboard-check',
            ],
            [
                'label' => 'Kelola Jadwal',
                'desc' => 'Atur jadwal latihan mingguan ekskul binaan',
                'route' => 'jadwal.index',
                'icon' => 'bi-calendar-week',
            ],
            [
                'label' => 'Pengumuman Ekskul',
                'desc' => 'Sampaikan informasi kegiatan ke anggota binaan',
                'route' => 'pengumuman.index',
                'icon' => 'bi-megaphone',
            ],
            [
                'label' => 'Prestasi Binaan',
                'desc' => 'Catat prestasi siswa dan kelola sertifikat',
                'route' => 'prestasi.index',
                'icon' => 'bi-trophy',
            ],
        ];
    @endphp

    {{-- Hero Banner Horizontal Menyatu --}}
    <section aria-label="Sambutan dashboard pembina" class="mb-3">
        <div
            class="ek-hero-banner"
            style="--ek-hero-bg: url('{{ asset('images/banner-pembina.png') }}');"
        >
            <div class="ek-hero-banner-content d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
                <div class="min-w-0">
                    <div class="ek-hero-eyebrow mb-1">
                        <i class="bi bi-person-workspace me-1" aria-hidden="true"></i>
                        <span>Selamat Datang · {{ $viewer['nama'] ?? 'Pembina Ekstrakurikuler' }}</span>
                    </div>
                    <h1 class="ek-hero-banner-title mb-2">Dashboard Pembina</h1>
                    <div class="ek-hero-accent-line" aria-hidden="true"></div>
                    <p class="ek-hero-banner-sub mb-0">
                        SMP IT Generasi Kreatif{{ !empty($tahunAjaran) ? ' · Tahun Ajaran ' . $tahunAjaran : '' }}
                    </p>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                    @if (Route::has('absensi.index'))
                        <a href="{{ route('absensi.index') }}" class="btn btn-ek-accent btn-sm px-3 d-inline-flex align-items-center gap-1">
                            <i class="bi bi-clipboard-check" aria-hidden="true"></i>
                            <span>Kelola Absensi</span>
                        </a>
                    @endif
                    @if (Route::has('pengumuman.create'))
                        <a href="{{ route('pengumuman.create') }}" class="btn btn-outline-light btn-sm px-3 d-inline-flex align-items-center gap-1">
                            <i class="bi bi-megaphone" aria-hidden="true"></i>
                            <span>Buat Pengumuman</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Grid simetris 4 kolom pada desktop untuk 4 metrik utama Pembina --}}
    <section aria-label="Ringkasan statistik pembina" class="mb-3">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-2">
            <div class="col">
                <x-stat-card
                    label="Anggota Binaan"
                    :value="$anggotaVal"
                    icon="bi-people-fill"
                    tone="midnight"
                    :href="Route::has('anggota.index') ? route('anggota.index') : null"
                    :hint="$statHint($anggotaVal, 'Belum ada anggota binaan', 'Lihat anggota aktif')"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Jadwal Binaan"
                    :value="$jadwalVal"
                    icon="bi-calendar-week"
                    tone="primary"
                    :href="Route::has('jadwal.index') ? route('jadwal.index') : null"
                    :hint="$statHint($jadwalVal, 'Belum ada jadwal binaan', 'Kelola jadwal latihan')"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Catatan Absensi"
                    :value="$absensiVal"
                    icon="bi-clipboard-check"
                    tone="success"
                    :href="Route::has('absensi.index') ? route('absensi.index') : null"
                    :hint="$statHint($absensiVal, 'Belum ada catatan absensi', 'Verifikasi kehadiran')"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Prestasi Binaan"
                    :value="$prestasiVal"
                    icon="bi-trophy-fill"
                    tone="accent"
                    :href="Route::has('prestasi.index') ? route('prestasi.index') : null"
                    :hint="$statHint($prestasiVal, 'Belum ada prestasi binaan', 'Lihat daftar prestasi')"
                />
            </div>
        </div>
    </section>

    <section aria-label="Akses cepat pembina">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h2 class="ek-dashboard-section-title mb-0">Akses Cepat</h2>
            <span class="small" style="color: var(--ek-text-muted);">Khusus ekstrakurikuler binaan</span>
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
