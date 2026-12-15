@extends('layouts.app')

@section('title', 'Pengumuman — EkskulKu')

@section('content')
    @php
        $rows = $rows ?? [];
        $role = $viewer['role'] ?? null;
        $viewerId = isset($viewer['id_user']) ? (string) $viewer['id_user'] : null;
        $canCreate = in_array($role, ['admin', 'pembina'], true);

        $subtitle = match ($role) {
            'admin' => 'Kelola pengumuman umum sekolah dan pengumuman khusus ekstrakurikuler.',
            'pembina' => 'Lihat pengumuman umum serta kelola pengumuman ekstrakurikuler binaan Anda.',
            'siswa' => 'Pantau pengumuman umum sekolah dan informasi ekstrakurikuler yang Anda ikuti.',
            'orang_tua' => 'Pantau pengumuman umum sekolah dan informasi ekstrakurikuler anak yang dipilih.',
            default => 'Daftar pengumuman resmi ekstrakurikuler dan sekolah.',
        };

        $totalCount = count($rows);
        $umumCount = 0;
        $ekskulCount = 0;
        $ekskulTargets = [];

        foreach ($rows as $row) {
            if (($row['id_ekskul'] ?? null) === null) {
                $umumCount++;
            } else {
                $ekskulCount++;
                $targetLabel = trim((string) ($row['nama_ekskul'] ?? ''));
                if ($targetLabel !== '' && ! in_array($targetLabel, $ekskulTargets, true)) {
                    $ekskulTargets[] = $targetLabel;
                }
            }
        }
        sort($ekskulTargets);

        $formatTimestamp = static function (?string $timestamp): string {
            if ($timestamp === null || trim($timestamp) === '') {
                return '—';
            }

            try {
                return \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $timestamp, 'Asia/Jakarta')
                    ->locale('id')
                    ->translatedFormat('d M Y · H:i') . ' WIB';
            } catch (\Throwable) {
                return $timestamp;
            }
        };
    @endphp

    <x-page-header
        title="Pengumuman"
        :subtitle="$subtitle"
    >
        @if ($canCreate)
            <x-slot:actions>
                <a href="{{ route('pengumuman.create') }}" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Tambah Pengumuman</span>
                </a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <section aria-label="Ringkasan pengumuman" class="mb-4">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-2">
            <div class="col">
                <x-stat-card
                    label="Total Pengumuman"
                    :value="$totalCount"
                    icon="bi-megaphone-fill"
                    tone="primary"
                    hint="Seluruh pengumuman yang dapat Anda akses"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Pengumuman Umum"
                    :value="$umumCount"
                    icon="bi-broadcast"
                    tone="accent"
                    hint="Informasi resmi untuk seluruh pengguna"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Pengumuman Ekskul"
                    :value="$ekskulCount"
                    icon="bi-stars"
                    tone="midnight"
                    hint="Informasi khusus ekstrakurikuler terkait"
                />
            </div>
        </div>
    </section>

    <section aria-label="Daftar pengumuman">
        @if ($rows === [])
            <x-empty-state
                icon="bi-megaphone"
                title="Belum ada pengumuman"
                :description="$canCreate
                    ? 'Belum ada pengumuman yang diterbitkan. Buat pengumuman baru untuk menyampaikan informasi.'
                    : 'Belum ada pengumuman yang tersedia untuk Anda saat ini.'"
                :action-label="$canCreate ? 'Tambah Pengumuman' : null"
                :action-href="$canCreate ? route('pengumuman.create') : null"
            />
        @else
            <div class="ek-card mb-3">
                <div class="p-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-md-6 col-lg-5">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white">
                                    <i class="bi bi-search text-muted" aria-hidden="true"></i>
                                </span>
                                <input
                                    id="ekPengumumanSearch"
                                    type="search"
                                    class="form-control"
                                    placeholder="Cari judul, isi, atau pembuat pengumuman..."
                                    aria-label="Cari pengumuman"
                                >
                            </div>
                        </div>

                        <div class="col-12 col-sm-6 col-md-4 col-lg-4">
                            <select id="ekPengumumanFilterScope" class="form-select form-select-sm" aria-label="Filter sasaran pengumuman">
                                <option value="">Semua Sasaran ({{ $totalCount }})</option>
                                <option value="umum">Umum ({{ $umumCount }})</option>
                                @foreach ($ekskulTargets as $targetName)
                                    <option value="{{ mb_strtolower($targetName) }}">{{ $targetName }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-sm-6 col-md-2 col-lg-3 text-md-end">
                            <span id="ekPengumumanCountLabel" class="small" style="color: var(--ek-text-muted);">
                                Menampilkan <strong>{{ $totalCount }}</strong> pengumuman
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div id="ekPengumumanList" class="row row-cols-1 row-cols-lg-2 g-3">
                @foreach ($rows as $row)
                    @php
                        $isUmum = ($row['id_ekskul'] ?? null) === null;
                        $namaEkskul = $row['nama_ekskul'] ?? null;
                        $scopeKey = $isUmum ? 'umum' : mb_strtolower(trim((string) ($namaEkskul ?? 'ekskul')));
                        $searchText = mb_strtolower(trim(
                            ($row['judul'] ?? '') . ' ' .
                            ($row['isi'] ?? '') . ' ' .
                            ($namaEkskul ?? 'umum') . ' ' .
                            ($row['nama_pembuat'] ?? '')
                        ));

                        $canEdit = $role === 'admin'
                            || ($role === 'pembina'
                                && ! $isUmum
                                && $viewerId !== null
                                && (string) ($row['id_user'] ?? '') === $viewerId);
                    @endphp

                    <div
                        class="col"
                        data-ek-pengumuman-card
                        data-search="{{ $searchText }}"
                        data-scope="{{ $scopeKey }}"
                    >
                        <article class="ek-card h-100 d-flex flex-column">
                            <div class="ek-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    @if ($isUmum)
                                        <x-badge
                                            variant="accent"
                                            icon="bi-broadcast"
                                            label="Umum"
                                        />
                                    @else
                                        <x-badge
                                            variant="info"
                                            icon="bi-stars"
                                            :label="$namaEkskul ?? 'Ekstrakurikuler'"
                                        />
                                    @endif

                                    <span
                                        class="small text-truncate"
                                        style="color: var(--ek-text-muted); font-size: 0.78rem;"
                                        @if (!empty($row['tanggal_dibuat'])) title="{{ $row['tanggal_dibuat'] }}" @endif
                                    >
                                        <i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $formatTimestamp($row['tanggal_dibuat'] ?? null) }}
                                    </span>
                                </div>

                                @if ($canEdit)
                                    <a
                                        href="{{ route('pengumuman.edit', ['pengumuman' => $row['id_pengumuman']]) }}"
                                        class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1"
                                    >
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        <span>Edit</span>
                                    </a>
                                @endif
                            </div>

                            <div class="p-3 p-md-4 d-flex flex-column flex-grow-1">
                                <h2 class="h5 fw-bold ek-heading mb-2">
                                    {{ $row['judul'] ?? 'Tanpa Judul' }}
                                </h2>

                                <p class="small mb-3 flex-grow-1" style="color: var(--ek-text-body); white-space: pre-line; line-height: 1.6;">{{ $row['isi'] ?? '' }}</p>

                                <div class="border-top pt-2 mt-auto d-flex flex-wrap align-items-center justify-content-between gap-2 small" style="color: var(--ek-text-muted); font-size: 0.78rem;">
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <i class="bi bi-person-circle" aria-hidden="true"></i>
                                        <span>Dibuat oleh <strong class="ek-heading">{{ ($row['nama_pembuat'] ?? '') !== '' ? $row['nama_pembuat'] : 'Pengelola' }}</strong></span>
                                    </span>
                                    <span>ID #{{ $row['id_pengumuman'] ?? '—' }}</span>
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>

            <div id="ekPengumumanNoMatch" class="d-none mt-3">
                <x-empty-state
                    icon="bi-search"
                    title="Tidak ada pengumuman yang cocok"
                    description="Coba ubah kata kunci pencarian atau filter sasaran pengumuman."
                />
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('ekPengumumanSearch');
    const scopeSelect = document.getElementById('ekPengumumanFilterScope');
    const countLabel = document.getElementById('ekPengumumanCountLabel');
    const noMatchBox = document.getElementById('ekPengumumanNoMatch');
    const cards = Array.from(document.querySelectorAll('[data-ek-pengumuman-card]'));

    if (!searchInput || !scopeSelect || cards.length === 0) {
        return;
    }

    const total = cards.length;

    const applyFilter = () => {
        const query = searchInput.value.trim().toLowerCase();
        const scope = scopeSelect.value;
        let visible = 0;

        cards.forEach((card) => {
            const matchSearch = query === '' || (card.dataset.search || '').includes(query);
            const matchScope = scope === '' || card.dataset.scope === scope;
            const show = matchSearch && matchScope;

            card.classList.toggle('d-none', !show);
            if (show) {
                visible++;
            }
        });

        if (noMatchBox) {
            noMatchBox.classList.toggle('d-none', visible > 0);
        }

        if (countLabel) {
            countLabel.innerHTML = visible === total
                ? `Menampilkan <strong>${total}</strong> pengumuman`
                : `Menampilkan <strong>${visible}</strong> dari ${total} pengumuman`;
        }
    };

    searchInput.addEventListener('input', applyFilter);
    scopeSelect.addEventListener('change', applyFilter);
});
</script>
@endpush
