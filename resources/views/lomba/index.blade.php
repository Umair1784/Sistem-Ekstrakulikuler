@extends('layouts.app')

@section('title', 'Data Lomba — EkskulKu')

@section('content')
    @php
        $resolvedMode = $mode ?? 'real';
        $resolvedTahunAjaran = $tahunAjaran ?? null;
        $rows = is_array($rows ?? null) ? $rows : [];
        $anak = is_array($anak ?? null) ? $anak : [];
        $anakAktif = is_array($anakAktif ?? null) ? $anakAktif : null;
        $role = $viewer['role'] ?? null;
        $isAdmin = $role === 'admin';
        $isPembina = $role === 'pembina';
        $isOrangTua = $role === 'orang_tua';
        $canCreate = in_array($role, ['admin', 'pembina'], true);

        $subtitle = match ($role) {
            'admin' => 'Kelola daftar perlombaan umum sekolah maupun khusus ekstrakurikuler.',
            'pembina' => 'Kelola daftar perlombaan untuk ekstrakurikuler yang Anda bina.',
            'siswa' => 'Lihat informasi perlombaan ekstrakurikuler dan perlombaan umum sekolah.',
            'orang_tua' => 'Lihat informasi perlombaan yang relevan untuk anak yang sedang dipilih.',
            default => 'Daftar kegiatan perlombaan ekstrakurikuler.',
        };

        $formatDate = static function (?string $date): string {
            if ($date === null || trim($date) === '') {
                return '—';
            }

            try {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $date, 'Asia/Jakarta')
                    ->locale('id')
                    ->translatedFormat('d M Y');
            } catch (\Throwable) {
                return $date;
            }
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
    @endphp

    <x-page-header
        title="Data Lomba"
        :subtitle="$subtitle"
    >
        @if ($canCreate)
            <x-slot:actions>
                <a href="{{ route('lomba.create') }}" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Tambah Lomba</span>
                </a>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if ($resolvedMode === 'mock')
        <x-alert type="warning" :dismissible="false" class="mb-3">
            <strong>MODE MOCK — data simulasi.</strong>
            Daftar lomba pada halaman ini merupakan data simulasi lokal
            @if (!empty($resolvedTahunAjaran))
                untuk Tahun Ajaran {{ $resolvedTahunAjaran }}.
            @endif
        </x-alert>
    @endif

    @if (isset($errors) && $errors->has('business'))
        <x-alert type="danger" :dismissible="false" class="mb-3">
            {{ $errors->first('business') }}
        </x-alert>
    @endif

    @if ($isOrangTua && $anakAktif !== null)
        <div class="ek-child-active-box p-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small">
                <span style="color: var(--ek-text-muted);">Menampilkan daftar lomba untuk anak aktif:</span>
                <strong class="ek-heading ms-1">{{ $anakAktif['nama'] ?? '—' }}</strong>
                <span class="text-muted mx-1">•</span>
                <span>NISN {{ $anakAktif['nisn'] ?? '—' }}</span>
                <span class="text-muted mx-1">•</span>
                <span>Kelas {{ $anakAktif['kelas'] ?? '—' }}</span>
            </div>
            @if (count($anak) > 1)
                <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-primary py-1 px-2">
                    <i class="bi bi-arrow-left-right me-1" aria-hidden="true"></i>Ganti Anak di Dashboard
                </a>
            @endif
        </div>
    @endif

    <section aria-label="Ringkasan data lomba" class="mb-4">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-2">
            <div class="col">
                <x-stat-card
                    label="Total Lomba"
                    :value="$totalCount"
                    icon="bi-flag-fill"
                    tone="primary"
                    hint="Seluruh lomba yang dapat Anda lihat"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Lomba Umum"
                    :value="$umumCount"
                    icon="bi-globe2"
                    tone="accent"
                    hint="Lomba tingkat sekolah atau lintas ekskul"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Lomba Ekstrakurikuler"
                    :value="$ekskulCount"
                    icon="bi-stars"
                    tone="midnight"
                    hint="Lomba khusus program ekstrakurikuler"
                />
            </div>
        </div>
    </section>

    <section aria-label="Daftar lomba">
        @if ($isOrangTua && ($anak === [] || $anakAktif === null))
            <x-empty-state
                icon="bi-people"
                title="Belum ada anak yang terhubung"
                description="Akun Orang Tua Anda belum memiliki data anak yang terhubung atau belum ada anak yang dipilih."
                action-label="Ke Dashboard"
                :action-href="route('dashboard')"
            />
        @elseif ($rows === [])
            <x-empty-state
                icon="bi-flag"
                title="Belum ada data lomba"
                :description="$canCreate
                    ? 'Belum ada perlombaan yang tercatat. Tambahkan data lomba baru untuk mulai mencatat agenda dan prestasi.'
                    : 'Belum ada data perlombaan yang tersedia saat ini.'"
                :action-label="$canCreate ? 'Tambah Lomba' : null"
                :action-href="$canCreate ? route('lomba.create') : null"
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
                                    id="ekLombaSearch"
                                    type="search"
                                    class="form-control"
                                    placeholder="Cari nama lomba, ekstrakurikuler, tingkat, atau lokasi..."
                                    aria-label="Cari lomba"
                                >
                            </div>
                        </div>

                        <div class="col-12 col-sm-6 col-md-3 col-lg-4">
                            <select id="ekLombaFilterScope" class="form-select form-select-sm" aria-label="Filter sasaran lomba">
                                <option value="">Semua Sasaran ({{ $totalCount }})</option>
                                <option value="umum">Lomba Umum ({{ $umumCount }})</option>
                                @foreach ($ekskulTargets as $targetName)
                                    <option value="{{ mb_strtolower($targetName) }}">{{ $targetName }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-sm-6 col-md-3 col-lg-3 text-md-end">
                            <span id="ekLombaCountLabel" class="small" style="color: var(--ek-text-muted);">
                                Menampilkan <strong>{{ $totalCount }}</strong> lomba
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ek-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover ek-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Nama Lomba &amp; Deskripsi</th>
                                <th scope="col">Ekstrakurikuler</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Tingkat</th>
                                <th scope="col">Lokasi</th>
                                @if ($canCreate)
                                    <th scope="col" class="text-end">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                @php
                                    $idLomba = $row['id_lomba'] ?? null;
                                    $isUmum = ($row['id_ekskul'] ?? null) === null;
                                    $namaEkskul = $row['nama_ekskul'] ?? null;
                                    $namaLomba = $row['nama_lomba'] ?? null;
                                    $tingkat = $row['tingkat'] ?? null;
                                    $lokasi = $row['lokasi'] ?? null;
                                    $deskripsi = $row['deskripsi'] ?? null;

                                    $scopeKey = $isUmum ? 'umum' : mb_strtolower(trim((string) ($namaEkskul ?? 'ekskul')));
                                    $searchText = mb_strtolower(trim(
                                        ($namaLomba ?? '') . ' ' .
                                        ($namaEkskul ?? 'umum') . ' ' .
                                        ($tingkat ?? '') . ' ' .
                                        ($lokasi ?? '') . ' ' .
                                        ($deskripsi ?? '')
                                    ));

                                    $canEditRow = $idLomba !== null && $idLomba !== ''
                                        && ($isAdmin || ($isPembina && ! $isUmum));
                                @endphp
                                <tr
                                    data-ek-lomba-row
                                    data-search="{{ $searchText }}"
                                    data-scope="{{ $scopeKey }}"
                                >
                                    <td style="min-width: 240px;">
                                        <div class="fw-semibold ek-heading">
                                            {{ ($namaLomba ?? '') !== '' ? $namaLomba : '—' }}
                                        </div>
                                        @if (($deskripsi ?? '') !== '')
                                            <div class="small text-truncate" style="color: var(--ek-text-muted); max-width: 340px;" title="{{ $deskripsi }}">
                                                {{ $deskripsi }}
                                            </div>
                                        @else
                                            <div class="small" style="color: var(--ek-text-muted);">Tanpa deskripsi</div>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        @if ($isUmum)
                                            <x-badge variant="accent" icon="bi-globe2" label="Lomba Umum" />
                                        @else
                                            <x-badge variant="info" icon="bi-stars" :label="$namaEkskul ?? 'Ekstrakurikuler'" />
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        {{ $formatDate($row['tanggal'] ?? null) }}
                                    </td>
                                    <td class="text-nowrap">
                                        @if (($tingkat ?? '') !== '')
                                            <x-badge variant="midnight" :label="ucfirst((string) $tingkat)" />
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ ($lokasi ?? '') !== '' ? $lokasi : '—' }}
                                    </td>
                                    @if ($canCreate)
                                        <td class="text-end text-nowrap">
                                            @if ($canEditRow)
                                                <a
                                                    href="{{ route('lomba.edit', ['lomba' => $idLomba]) }}"
                                                    class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1"
                                                >
                                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                    <span>Edit</span>
                                                </a>
                                            @else
                                                <span class="small" style="color: var(--ek-text-muted);">—</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach

                            <tr id="ekLombaNoMatch" class="d-none">
                                <td colspan="{{ $canCreate ? 6 : 5 }}" class="text-center py-4 small" style="color: var(--ek-text-muted);">
                                    <i class="bi bi-search me-1" aria-hidden="true"></i>
                                    Tidak ada lomba yang cocok dengan filter pencarian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('ekLombaSearch');
    const scopeSelect = document.getElementById('ekLombaFilterScope');
    const countLabel = document.getElementById('ekLombaCountLabel');
    const noMatchRow = document.getElementById('ekLombaNoMatch');
    const rows = Array.from(document.querySelectorAll('[data-ek-lomba-row]'));

    if (!searchInput || !scopeSelect || rows.length === 0) {
        return;
    }

    const total = rows.length;

    const applyFilter = () => {
        const query = searchInput.value.trim().toLowerCase();
        const scope = scopeSelect.value;
        let visible = 0;

        rows.forEach((row) => {
            const matchSearch = query === '' || (row.dataset.search || '').includes(query);
            const matchScope = scope === '' || row.dataset.scope === scope;
            const show = matchSearch && matchScope;

            row.classList.toggle('d-none', !show);
            if (show) {
                visible++;
            }
        });

        if (noMatchRow) {
            noMatchRow.classList.toggle('d-none', visible > 0);
        }

        if (countLabel) {
            countLabel.innerHTML = visible === total
                ? `Menampilkan <strong>${total}</strong> lomba`
                : `Menampilkan <strong>${visible}</strong> dari ${total} lomba`;
        }
    };

    searchInput.addEventListener('input', applyFilter);
    scopeSelect.addEventListener('change', applyFilter);
});
</script>
@endpush
