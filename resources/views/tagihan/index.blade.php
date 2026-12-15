@extends('layouts.app')

@section('title', 'Tagihan & Pembayaran — EkskulKu')

@section('content')
    @php
        $resolvedMode = $mode ?? 'real';
        $resolvedTahunAjaran = $tahunAjaran ?? null;
        $rows = is_array($rows ?? null) ? $rows : [];
        $anak = is_array($anak ?? null) ? $anak : [];
        $anakAktif = is_array($anakAktif ?? null) ? $anakAktif : null;
        $role = $viewer['role'] ?? null;
        $isAdmin = $role === 'admin';
        $isOrangTua = $role === 'orang_tua';

        $subtitle = match ($role) {
            'admin' => 'Kelola tagihan ekstrakurikuler, pantau sisa pembayaran, dan lanjutkan verifikasi.',
            'siswa' => 'Pantau rincian tagihan, total pembayaran terverifikasi, dan sisa tagihan Anda.',
            'orang_tua' => 'Pantau rincian tagihan dan status pembayaran untuk anak yang sedang dipilih.',
            default => 'Daftar tagihan kegiatan ekstrakurikuler.',
        };

        $toCents = static function (mixed $amount): ?int {
            if ($amount === null) {
                return null;
            }

            $str = trim((string) $amount);
            if ($str === '' || ! preg_match('/^\d+(?:\.(\d{1,2}))?$/', $str, $matches)) {
                return null;
            }

            [$whole] = explode('.', $str);
            $frac = str_pad($matches[1] ?? '', 2, '0', STR_PAD_RIGHT);

            return ((int) $whole * 100) + (int) $frac;
        };

        $formatRupiah = static function (mixed $amount) use ($toCents): string {
            $cents = $toCents($amount);
            if ($cents === null) {
                return '—';
            }

            $whole = intdiv($cents, 100);
            $frac = $cents % 100;
            $formattedWhole = number_format($whole, 0, ',', '.');

            return $frac > 0
                ? 'Rp ' . $formattedWhole . ',' . str_pad((string) $frac, 2, '0', STR_PAD_LEFT)
                : 'Rp ' . $formattedWhole;
        };

        $formatCentsRupiah = static function (int $cents): string {
            $whole = intdiv($cents, 100);
            $frac = $cents % 100;
            $formattedWhole = number_format($whole, 0, ',', '.');

            return $frac > 0
                ? 'Rp ' . $formattedWhole . ',' . str_pad((string) $frac, 2, '0', STR_PAD_LEFT)
                : 'Rp ' . $formattedWhole;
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
        $unpaidCount = 0;
        $paidCount = 0;
        $totalSisaCents = 0;

        foreach ($rows as $row) {
            $status = $row['status_tagihan'] ?? null;
            if ($status === 'lunas') {
                $paidCount++;
            } elseif (in_array($status, ['belum_lunas', 'sebagian'], true)) {
                $unpaidCount++;
            }

            $sisaCents = $toCents($row['sisa_tagihan'] ?? null);
            if ($sisaCents !== null) {
                $totalSisaCents += $sisaCents;
            }
        }
    @endphp

    <x-page-header
        title="Tagihan &amp; Pembayaran"
        :subtitle="$subtitle"
    >
        @if ($isAdmin)
            <x-slot:actions>
                <a href="{{ route('tagihan.create') }}" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Tambah Tagihan</span>
                </a>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if ($resolvedMode === 'mock')
        <x-alert type="warning" :dismissible="false" class="mb-3">
            <strong>MODE MOCK — data simulasi.</strong>
            Data tagihan yang tampil pada halaman ini hanya simulasi lokal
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
                <span style="color: var(--ek-text-muted);">Menampilkan tagihan untuk anak aktif:</span>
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

    <section aria-label="Ringkasan tagihan" class="mb-4">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-2">
            <div class="col">
                <x-stat-card
                    label="Total Tagihan"
                    :value="$totalCount"
                    icon="bi-receipt"
                    tone="primary"
                    hint="Jumlah tagihan pada daftar ini"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Belum Lunas / Sebagian"
                    :value="$unpaidCount"
                    icon="bi-exclamation-circle"
                    tone="warning"
                    hint="Tagihan yang masih memiliki sisa"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Tagihan Lunas"
                    :value="$paidCount"
                    icon="bi-check-all"
                    tone="success"
                    hint="Pembayaran terverifikasi penuh"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Total Sisa Tagihan"
                    :value="$formatCentsRupiah($totalSisaCents)"
                    icon="bi-wallet2"
                    tone="danger"
                    hint="Akumulasi sisa tagihan aktif"
                />
            </div>
        </div>
    </section>

    <section aria-label="Daftar tagihan">
        @if ($isOrangTua && ($anak === [] || $anakAktif === null))
            <x-empty-state
                icon="bi-people"
                title="Belum ada anak yang terhubung"
                description="Akun Orang Tua Anda belum memiliki data anak yang terhubung atau belum ada anak yang dipilih. Hubungi Admin bila penautan siswa belum dilakukan."
                action-label="Ke Dashboard"
                :action-href="route('dashboard')"
            />
        @elseif ($rows === [])
            <x-empty-state
                icon="bi-receipt-cutoff"
                title="Belum ada data tagihan"
                :description="$isAdmin
                    ? 'Belum ada tagihan ekstrakurikuler yang dibuat. Tambahkan tagihan untuk pendaftaran yang sudah disetujui.'
                    : 'Belum ada tagihan ekstrakurikuler yang tercatat saat ini.'"
                :action-label="$isAdmin ? 'Tambah Tagihan' : null"
                :action-href="$isAdmin ? route('tagihan.create') : null"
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
                                    id="ekTagihanSearch"
                                    type="search"
                                    class="form-control"
                                    placeholder="Cari siswa, ekstrakurikuler, jenis, atau periode..."
                                    aria-label="Cari tagihan"
                                >
                            </div>
                        </div>

                        <div class="col-12 col-sm-6 col-md-3 col-lg-3">
                            <select id="ekTagihanFilterStatus" class="form-select form-select-sm" aria-label="Filter status tagihan">
                                <option value="">Semua Status ({{ $totalCount }})</option>
                                <option value="belum_lunas">Belum Lunas</option>
                                <option value="sebagian">Sebagian</option>
                                <option value="lunas">Lunas</option>
                            </select>
                        </div>

                        <div class="col-12 col-sm-6 col-md-3 col-lg-4 text-md-end">
                            <span id="ekTagihanCountLabel" class="small" style="color: var(--ek-text-muted);">
                                Menampilkan <strong>{{ $totalCount }}</strong> tagihan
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
                                <th scope="col">Siswa &amp; Ekskul</th>
                                <th scope="col">Jenis &amp; Periode</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Nominal</th>
                                <th scope="col">Sisa Tagihan</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="ekTagihanTableBody">
                            @foreach ($rows as $row)
                                @php
                                    $idTagihan = $row['id_tagihan'] ?? null;
                                    $statusTagihan = $row['status_tagihan'] ?? null;
                                    $namaSiswa = $row['nama_siswa'] ?? null;
                                    $namaEkskul = $row['nama_ekskul'] ?? null;
                                    $jenisTagihan = $row['jenis_tagihan'] ?? null;
                                    $periode = $row['periode'] ?? null;
                                    $searchText = mb_strtolower(trim(
                                        ($namaSiswa ?? '') . ' ' .
                                        ($namaEkskul ?? '') . ' ' .
                                        ($jenisTagihan ?? '') . ' ' .
                                        ($periode ?? '') . ' ' .
                                        ($idTagihan ?? '')
                                    ));
                                @endphp
                                <tr
                                    data-ek-tagihan-row
                                    data-search="{{ $searchText }}"
                                    data-status="{{ $statusTagihan ?? '' }}"
                                >
                                    <td>
                                        <div class="fw-semibold ek-heading">{{ ($namaSiswa ?? '') !== '' ? $namaSiswa : '—' }}</div>
                                        <div class="small" style="color: var(--ek-text-muted);">
                                            {{ ($namaEkskul ?? '') !== '' ? $namaEkskul : '—' }}
                                            @if ($idTagihan !== null && $idTagihan !== '')
                                                <span class="text-muted mx-1">•</span>#{{ $idTagihan }}
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-capitalize">{{ ($jenisTagihan ?? '') !== '' ? $jenisTagihan : '—' }}</div>
                                        <div class="small" style="color: var(--ek-text-muted);">
                                            Periode: {{ ($periode ?? '') !== '' ? $periode : '—' }}
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="small">
                                            <span style="color: var(--ek-text-muted);">Terbit:</span>
                                            {{ $formatDate($row['tanggal_tagihan'] ?? null) }}
                                        </div>
                                        <div class="small">
                                            <span style="color: var(--ek-text-muted);">Jatuh tempo:</span>
                                            <span class="fw-semibold">{{ $formatDate($row['jatuh_tempo'] ?? null) }}</span>
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="fw-semibold ek-heading">{{ $formatRupiah($row['nominal'] ?? null) }}</div>
                                        <div class="small" style="color: var(--ek-text-muted);">
                                            Terverifikasi: {{ $formatRupiah($row['total_terverifikasi'] ?? null) }}
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        <span class="fw-bold {{ ($statusTagihan ?? '') === 'lunas' ? 'text-success' : 'ek-heading' }}">
                                            {{ $formatRupiah($row['sisa_tagihan'] ?? null) }}
                                        </span>
                                    </td>
                                    <td class="text-nowrap">
                                        <x-badge :status="$statusTagihan" />
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                            @if ($idTagihan !== null && $idTagihan !== '')
                                                <a
                                                    href="{{ route('pembayaran.index', ['tagihan' => $idTagihan]) }}"
                                                    class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1"
                                                >
                                                    <i class="bi bi-cash-stack" aria-hidden="true"></i>
                                                    <span>Pembayaran</span>
                                                </a>

                                                @if ($isAdmin)
                                                    <a
                                                        href="{{ route('tagihan.edit', ['tagihan' => $idTagihan]) }}"
                                                        class="btn btn-sm btn-outline-secondary py-1 px-2 d-inline-flex align-items-center gap-1"
                                                    >
                                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                        <span>Edit</span>
                                                    </a>
                                                @endif
                                            @else
                                                <span class="small text-muted">—</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach

                            <tr id="ekTagihanNoMatch" class="d-none">
                                <td colspan="7" class="text-center py-4 small" style="color: var(--ek-text-muted);">
                                    <i class="bi bi-search me-1" aria-hidden="true"></i>
                                    Tidak ada tagihan yang cocok dengan filter pencarian.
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
    const searchInput = document.getElementById('ekTagihanSearch');
    const statusSelect = document.getElementById('ekTagihanFilterStatus');
    const countLabel = document.getElementById('ekTagihanCountLabel');
    const noMatchRow = document.getElementById('ekTagihanNoMatch');
    const rows = Array.from(document.querySelectorAll('[data-ek-tagihan-row]'));

    if (!searchInput || !statusSelect || rows.length === 0) {
        return;
    }

    const total = rows.length;

    const applyFilter = () => {
        const query = searchInput.value.trim().toLowerCase();
        const status = statusSelect.value;
        let visible = 0;

        rows.forEach((row) => {
            const matchSearch = query === '' || (row.dataset.search || '').includes(query);
            const matchStatus = status === '' || row.dataset.status === status;
            const show = matchSearch && matchStatus;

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
                ? `Menampilkan <strong>${total}</strong> tagihan`
                : `Menampilkan <strong>${visible}</strong> dari ${total} tagihan`;
        }
    };

    searchInput.addEventListener('input', applyFilter);
    statusSelect.addEventListener('change', applyFilter);
});
</script>
@endpush
