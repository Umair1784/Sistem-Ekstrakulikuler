@props([
    'viewer' => null,
    'tahunAjaran' => null,
    'anakAktif' => null,
])

@php
    $nama = trim((string) ($viewer['nama'] ?? 'Pengguna'));
    $role = $viewer['role'] ?? null;

    $parts = preg_split('/\s+/', $nama) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    if ($initials === '') {
        $initials = 'EK';
    }
@endphp

<header class="ek-navbar d-flex align-items-center px-3 px-md-4">
    <div class="w-100 d-flex align-items-center justify-content-between gap-2 gap-md-3">
        {{-- Kiri: tombol offcanvas mobile + tahun ajaran --}}
        <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
            <button
                type="button"
                class="ek-navbar-toggle d-lg-none"
                data-bs-toggle="offcanvas"
                data-bs-target="#ekSidebarOffcanvas"
                aria-controls="ekSidebarOffcanvas"
                aria-label="Buka menu navigasi"
            >
                <i class="bi bi-list fs-5" aria-hidden="true"></i>
            </button>

            <span class="fw-bold ek-heading d-lg-none text-truncate">EkskulKu</span>

            @if (!empty($tahunAjaran))
                <span class="ek-year-pill d-none d-sm-inline-flex" title="Tahun Ajaran Aktif">
                    <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                    <span>TA {{ $tahunAjaran }}</span>
                </span>
            @endif
        </div>

        {{-- Kanan: konteks anak aktif (Orang Tua), identitas pengguna, dan logout --}}
        <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
            @if ($role === 'orang_tua' && !empty($anakAktif))
                <a
                    href="{{ Route::has('dashboard') ? route('dashboard') : '#' }}"
                    class="ek-child-pill text-decoration-none d-none d-md-inline-flex"
                    title="Anak aktif saat ini"
                >
                    <i class="bi bi-person-heart flex-shrink-0" aria-hidden="true"></i>
                    <span class="text-truncate">
                        {{ $anakAktif['nama'] }} ({{ $anakAktif['kelas'] }})
                    </span>
                </a>
            @endif

            @if (!empty($viewer))
                <div class="ek-user-chip">
                    <span class="ek-user-avatar" aria-hidden="true">{{ $initials }}</span>
                    <div class="d-none d-sm-block min-w-0 lh-sm">
                        <div class="fw-semibold small text-truncate ek-heading" style="max-width: 180px;">
                            {{ $nama }}
                        </div>
                        <div class="mt-1">
                            <x-badge :status="$role" class="py-0 px-2" style="font-size: 0.68rem;" />
                        </div>
                    </div>
                </div>

                @if (Route::has('logout'))
                    <form method="POST" action="{{ route('logout') }}" class="d-inline flex-shrink-0">
                        @csrf
                        <button
                            type="submit"
                            class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"
                            aria-label="Logout"
                        >
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            <span class="d-none d-md-inline">Logout</span>
                        </button>
                    </form>
                @endif
            @endif
        </div>
    </div>
</header>
