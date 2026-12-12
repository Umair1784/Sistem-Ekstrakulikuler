@extends('layouts.app')

@section('title', 'Dashboard Orang Tua — EkskulKu')

@section('content')
    @php
        $anak = $anak ?? [];
        $anakAktif = $anakAktif ?? null;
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
                'label' => 'Riwayat Absensi',
                'desc' => 'Pantau kehadiran ekstrakurikuler anak (hanya baca)',
                'route' => 'absensi.index',
                'icon' => 'bi-clipboard-check',
            ],
            [
                'label' => 'Tagihan & Pembayaran',
                'desc' => 'Lihat rincian tagihan dan status verifikasi (hanya baca)',
                'route' => 'tagihan.index',
                'icon' => 'bi-receipt',
            ],
            [
                'label' => 'Jadwal Mingguan',
                'desc' => 'Pantau hari, jam, dan lokasi latihan anak (hanya baca)',
                'route' => 'jadwal.index',
                'icon' => 'bi-calendar-week',
            ],
            [
                'label' => 'Prestasi Anak',
                'desc' => 'Lihat riwayat juara dan sertifikat anak (hanya baca)',
                'route' => 'prestasi.index',
                'icon' => 'bi-trophy',
            ],
        ];
    @endphp

    {{-- Panel Pemilih Anak berada paling atas sebelum Hero Banner dan Stat Card --}}
    <section aria-label="Pemilih anak aktif" class="mb-3">
        @if (!empty($anak))
            <div class="ek-child-selector-card p-3">
                <div class="row g-2 g-md-3 align-items-end">
                    <div class="col-12 col-lg-7">
                        <form method="POST" action="{{ route('orang-tua.anak.select') }}">
                            @csrf
                            <label for="id_siswa" class="form-label small fw-bold ek-heading mb-1">
                                <i class="bi bi-person-lines-fill me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                                Pilih Anak Terhubung
                            </label>
                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <select id="id_siswa" name="id_siswa" class="form-select form-select-sm @error('id_siswa') is-invalid @enderror">
                                    @foreach ($anak as $child)
                                        <option value="{{ $child['id_siswa'] }}" @selected(($anakAktif['id_siswa'] ?? null) === $child['id_siswa'])>
                                            {{ $child['nama'] }} (NISN: {{ $child['nisn'] }}, Kelas {{ $child['kelas'] }})
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm flex-shrink-0 px-3">
                                    <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>
                                    Pilih Anak
                                </button>
                            </div>
                            <x-field-error field="id_siswa" />
                        </form>
                    </div>

                    <div class="col-12 col-lg-5">
                        @if ($anakAktif !== null)
                            <div class="ek-child-active-box px-3 py-2">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                    <span class="small">
                                        Anak aktif: <strong>{{ $anakAktif['nama'] }}</strong>
                                    </span>
                                    <x-badge status="aktif" label="Terhubung" />
                                </div>
                                <div class="d-flex flex-wrap gap-3 small" style="color: var(--ek-text-muted); font-size: 0.78rem;">
                                    <span>NISN: <strong class="text-body">{{ $anakAktif['nisn'] }}</strong></span>
                                    <span>Kelas: <strong class="text-body">{{ $anakAktif['kelas'] }}</strong></span>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <x-empty-state
                icon="bi-people"
                title="Belum ada data anak terhubung"
                description="Akun Orang Tua ini belum terhubung ke data siswa. Silakan hubungi Admin sekolah untuk menautkan akun anak Anda."
            />
        @endif
    </section>

    {{-- Hero Banner Horizontal Menyatu tepat di bawah panel Pilih Anak Terhubung --}}
    <section aria-label="Sambutan dashboard orang tua" class="mb-3">
        <div
            class="ek-hero-banner"
            style="--ek-hero-bg: url('{{ asset('images/banner-sekolah.jpeg') }}');"
        >
            <div class="ek-hero-banner-content d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
                <div class="min-w-0">
                    <div class="ek-hero-eyebrow mb-1">
                        <i class="bi bi-people me-1" aria-hidden="true"></i>
                        <span>Selamat Datang · {{ $viewer['nama'] ?? 'Orang Tua / Wali' }}</span>
                    </div>
                    <h1 class="ek-hero-banner-title mb-2">Dashboard Orang Tua</h1>
                    <div class="ek-hero-accent-line" aria-hidden="true"></div>
                    <p class="ek-hero-banner-sub mb-0">
                        SMP IT Generasi Kreatif{{ !empty($tahunAjaran) ? ' · Tahun Ajaran ' . $tahunAjaran : '' }}
                    </p>
                </div>

                @if ($anakAktif !== null)
                    <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                        @if (Route::has('anggota.index'))
                            <a href="{{ route('anggota.index') }}" class="btn btn-ek-accent btn-sm px-3 d-inline-flex align-items-center gap-1">
                                <i class="bi bi-people" aria-hidden="true"></i>
                                <span>Keanggotaan Anak</span>
                            </a>
                        @endif
                        @if (Route::has('jadwal.index'))
                            <a href="{{ route('jadwal.index') }}" class="btn btn-outline-light btn-sm px-3 d-inline-flex align-items-center gap-1">
                                <i class="bi bi-calendar-week" aria-hidden="true"></i>
                                <span>Jadwal Mingguan</span>
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if ($anakAktif !== null)
        <section aria-label="Ringkasan statistik anak" class="mb-3">
            <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-2">
                <div class="col">
                    <x-stat-card
                        label="Keanggotaan Ekskul"
                        :value="$anggotaVal"
                        icon="bi-people-fill"
                        tone="midnight"
                        :href="Route::has('anggota.index') ? route('anggota.index') : null"
                        :hint="$statHint($anggotaVal, 'Anak belum tergabung di ekskul', 'Lihat daftar keanggotaan')"
                    />
                </div>
                <div class="col">
                    <x-stat-card
                        label="Pendaftaran Menunggu"
                        :value="$pendaftaranVal"
                        icon="bi-hourglass-split"
                        tone="warning"
                        :hint="$statHint($pendaftaranVal, 'Tidak ada pengajuan menunggu', 'Menunggu keputusan Admin')"
                    />
                </div>
                <div class="col">
                    <x-stat-card
                        label="Jadwal Mingguan"
                        :value="$jadwalVal"
                        icon="bi-calendar-week"
                        tone="primary"
                        :href="Route::has('jadwal.index') ? route('jadwal.index') : null"
                        :hint="$statHint($jadwalVal, 'Belum ada jadwal aktif', 'Lihat jadwal latihan anak')"
                    />
                </div>
                <div class="col">
                    <x-stat-card
                        label="Catatan Absensi"
                        :value="$absensiVal"
                        icon="bi-clipboard-check"
                        tone="success"
                        :href="Route::has('absensi.index') ? route('absensi.index') : null"
                        :hint="$statHint($absensiVal, 'Belum ada catatan absensi', 'Pantau kehadiran anak')"
                    />
                </div>
                <div class="col">
                    <x-stat-card
                        label="Prestasi Anak"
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
                        :hint="$statHint($tagihanVal, 'Tidak ada tagihan tertunggak', 'Lihat rincian tagihan')"
                    />
                </div>
            </div>
        </section>

        <section aria-label="Akses cepat orang tua">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h2 class="ek-dashboard-section-title mb-0">Akses Cepat</h2>
                <span class="small" style="color: var(--ek-text-muted);">Akses pemantauan anak (hanya baca)</span>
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
    @endif
@endsection
