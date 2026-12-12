@props([
    'viewer' => null,
    'tahunAjaran' => null,
])

@php
    $role = $viewer['role'] ?? null;

    $sections = [
        [
            'title' => 'Utama',
            'items' => [
                [
                    'label' => 'Dashboard',
                    'route' => 'dashboard',
                    'active' => ['dashboard'],
                    'icon' => 'bi-speedometer2',
                    'roles' => ['admin', 'pembina', 'siswa', 'orang_tua'],
                ],
                [
                    'label' => 'Akun & Profil',
                    'route' => 'akun.index',
                    'active' => ['akun.*'],
                    'icon' => 'bi-person-gear',
                    'roles' => ['admin'],
                ],
            ],
        ],
        [
            'title' => 'Ekstrakurikuler',
            'items' => [
                [
                    'label' => match ($role) {
                        'pembina' => 'Ekskul Binaan',
                        'siswa' => 'Katalog Ekskul',
                        default => 'Ekstrakurikuler',
                    },
                    'route' => 'ekstrakurikuler.index',
                    'active' => ['ekstrakurikuler.*'],
                    'icon' => 'bi-grid-1x2',
                    'roles' => ['admin', 'pembina', 'siswa', 'orang_tua'],
                ],
                [
                    'label' => 'Pendaftaran',
                    'route' => 'pendaftaran.index',
                    'active' => ['pendaftaran.*'],
                    'icon' => 'bi-journal-plus',
                    'roles' => ['admin', 'siswa'],
                ],
                [
                    'label' => in_array($role, ['siswa', 'orang_tua'], true) ? 'Keanggotaan' : 'Anggota',
                    'route' => 'anggota.index',
                    'active' => ['anggota.*'],
                    'icon' => 'bi-people',
                    'roles' => ['admin', 'pembina', 'siswa', 'orang_tua'],
                ],
                [
                    'label' => 'Jadwal',
                    'route' => 'jadwal.index',
                    'active' => ['jadwal.*'],
                    'icon' => 'bi-calendar-week',
                    'roles' => ['admin', 'pembina', 'siswa', 'orang_tua'],
                ],
                [
                    'label' => 'Absensi',
                    'route' => 'absensi.index',
                    'active' => ['absensi.*'],
                    'icon' => 'bi-clipboard-check',
                    'roles' => ['admin', 'pembina', 'siswa', 'orang_tua'],
                ],
                [
                    'label' => 'Pengumuman',
                    'route' => 'pengumuman.index',
                    'active' => ['pengumuman.*'],
                    'icon' => 'bi-megaphone',
                    'roles' => ['admin', 'pembina', 'siswa', 'orang_tua'],
                ],
            ],
        ],
        [
            'title' => 'Keuangan & Prestasi',
            'items' => [
                [
                    'label' => 'Tagihan & Pembayaran',
                    'route' => 'tagihan.index',
                    'active' => ['tagihan.*', 'pembayaran.*'],
                    'icon' => 'bi-receipt',
                    'roles' => ['admin', 'siswa', 'orang_tua'],
                ],
                [
                    'label' => 'Lomba',
                    'route' => 'lomba.index',
                    'active' => ['lomba.*'],
                    'icon' => 'bi-flag',
                    'roles' => ['admin', 'pembina', 'siswa', 'orang_tua'],
                ],
                [
                    'label' => 'Prestasi',
                    'route' => 'prestasi.index',
                    'active' => ['prestasi.*'],
                    'icon' => 'bi-trophy',
                    'roles' => ['admin', 'pembina', 'siswa', 'orang_tua'],
                ],
                [
                    'label' => $role === 'pembina' ? 'Rekap Binaan' : 'Rekap',
                    'route' => 'rekap.index',
                    'active' => ['rekap.*'],
                    'icon' => 'bi-file-earmark-bar-graph',
                    'roles' => ['admin', 'pembina'],
                ],
            ],
        ],
    ];
@endphp

<aside
    id="ekSidebarOffcanvas"
    class="ek-sidebar offcanvas-lg offcanvas-start"
    tabindex="-1"
    aria-labelledby="ekSidebarLabel"
>
    <div class="ek-sidebar-inner">
        <div class="ek-sidebar-brand">
            <a href="{{ Route::has('dashboard') ? route('dashboard') : '#' }}" class="d-flex align-items-center gap-2 text-decoration-none min-w-0">
                <img
                    src="{{ asset('images/logo-sekolah.webp') }}"
                    alt="Logo Sekolah"
                    class="ek-sidebar-logo"
                >
                <div class="min-w-0">
                    <div id="ekSidebarLabel" class="ek-sidebar-brand-name text-truncate">EKSKULKU</div>
                    <div class="ek-sidebar-brand-sub text-truncate">Portal Ekstrakurikuler</div>
                </div>
            </a>

            <button
                type="button"
                class="btn-close btn-close-white d-lg-none"
                data-bs-dismiss="offcanvas"
                data-bs-target="#ekSidebarOffcanvas"
                aria-label="Tutup menu navigasi"
            ></button>
        </div>

        <nav class="ek-sidebar-nav" aria-label="Menu utama">
            @foreach ($sections as $section)
                @php
                    $visibleItems = array_values(array_filter(
                        $section['items'],
                        static fn (array $item): bool => $role !== null
                            && in_array($role, $item['roles'], true)
                            && Route::has($item['route'])
                    ));
                @endphp

                @if ($visibleItems !== [])
                    <div class="ek-sidebar-section">{{ $section['title'] }}</div>
                    <ul class="list-unstyled mb-2">
                        @foreach ($visibleItems as $item)
                            @php($isActive = request()->routeIs(...$item['active']))
                            <li>
                                <a
                                    href="{{ route($item['route']) }}"
                                    class="ek-sidebar-link {{ $isActive ? 'is-active' : '' }}"
                                    @if ($isActive) aria-current="page" @endif
                                >
                                    <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                                    <span class="text-truncate">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endforeach
        </nav>

        <div class="ek-sidebar-footer">
            @if (!empty($tahunAjaran))
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <span>Tahun Ajaran</span>
                    <span class="fw-semibold text-white">{{ $tahunAjaran }}</span>
                </div>
            @endif
            @if (!empty($viewer['role']))
                <div class="d-flex align-items-center justify-content-between gap-2 mt-1">
                    <span>Hak Akses</span>
                    <span class="text-capitalize fw-semibold" style="color: var(--ek-golden-sand);">
                        {{ str_replace('_', ' ', $viewer['role']) }}
                    </span>
                </div>
            @endif
        </div>
    </div>
</aside>
