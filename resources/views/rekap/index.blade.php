@extends('layouts.app')

@section('title', 'Rekap Laporan — EkskulKu')

@section('content')
    @php
        $rows = $rows ?? [];
        $options = $options ?? [];
        $jenisOptions = $options['jenis'] ?? [];
        $ekskulOptions = $options['id_ekskul'] ?? [];
        $jenis = (string) ($jenis ?? 'rekap');
        $selectedEkskul = (string) ($selectedEkskul ?? '');

        $jenisLabel = $jenis;
        foreach ($jenisOptions as $opt) {
            if (($opt['value'] ?? '') === $jenis) {
                $jenisLabel = $opt['label'] ?? $jenis;
                break;
            }
        }

        $ekskulLabel = 'Semua Ekstrakurikuler Berwenang';
        foreach ($ekskulOptions as $opt) {
            if ((string) ($opt['value'] ?? '') === $selectedEkskul && $selectedEkskul !== '') {
                $ekskulLabel = $opt['label'] ?? $selectedEkskul;
                break;
            }
        }

        $totalRows = count($rows);
        $columns = $totalRows > 0 ? array_keys($rows[0]) : [];
        $columnCount = count($columns);

        $formatHeader = static function (string $col): string {
            $cleaned = str_replace('_', ' ', $col);
            return mb_convert_case($cleaned, MB_CASE_TITLE, 'UTF-8');
        };
    @endphp

    <x-page-header
        title="Rekap Laporan"
        :subtitle="'Tinjau ringkasan data ' . mb_strtolower($jenisLabel) . ' berdasarkan cakupan ekstrakurikuler yang Anda kelola.'"
        :back-url="route('dashboard')"
        back-label="Kembali ke Dashboard"
    />

    <section aria-label="Ringkasan rekap laporan" class="mb-4">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-2">
            <div class="col">
                <x-stat-card
                    label="Total Baris Data"
                    :value="$totalRows"
                    icon="bi-table"
                    tone="primary"
                    hint="Jumlah entri sesuai filter aktif"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Jenis Rekap"
                    :value="ucfirst($jenisLabel)"
                    icon="bi-file-earmark-bar-graph-fill"
                    tone="accent"
                    hint="Kategori laporan yang sedang ditampilkan"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Jumlah Kolom"
                    :value="$columnCount"
                    icon="bi-layout-three-columns"
                    tone="midnight"
                    :hint="$selectedEkskul === '' ? 'Cakupan: Semua ekskul berwenang' : 'Cakupan: ' . $ekskulLabel"
                />
            </div>
        </div>
    </section>

    <section aria-label="Filter rekap laporan" class="mb-4">
        <div class="ek-card">
            <div class="ek-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="ek-form-section-title mb-0">
                    <i class="bi bi-funnel me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                    Filter Rekap
                </h2>
                <x-badge
                    variant="info"
                    icon="bi-layers"
                    :label="$ekskulLabel"
                />
            </div>

            <div class="p-3 p-md-4">
                <form method="GET" action="{{ route('rekap.index') }}" class="row g-3 align-items-end">
                    <div class="col-12 col-md-5">
                        <label for="jenis" class="form-label small fw-semibold ek-heading mb-1">
                            Jenis Rekap
                        </label>
                        <select id="jenis" name="jenis" class="form-select form-select-sm">
                            @foreach ($jenisOptions as $opt)
                                <option value="{{ $opt['value'] }}" @selected($jenis === (string) $opt['value'])>
                                    {{ $opt['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-5">
                        <label for="id_ekskul" class="form-label small fw-semibold ek-heading mb-1">
                            Ekstrakurikuler
                        </label>
                        <select id="id_ekskul" name="id_ekskul" class="form-select form-select-sm">
                            <option value="" @selected($selectedEkskul === '')>
                                Semua Ekstrakurikuler Berwenang
                            </option>
                            @foreach ($ekskulOptions as $opt)
                                <option
                                    value="{{ $opt['value'] }}"
                                    @selected($selectedEkskul === (string) $opt['value'])
                                >
                                    {{ $opt['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-2 d-grid">
                        <button type="submit" class="btn btn-primary btn-sm d-inline-flex align-items-center justify-content-center gap-1">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <span>Tampilkan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <section aria-label="Hasil rekap laporan">
        @if ($rows === [])
            <x-empty-state
                icon="bi-clipboard-data"
                title="Belum ada data rekap"
                description="Belum ada data rekap untuk kombinasi jenis laporan dan ekstrakurikuler yang dipilih."
            />
        @else
            <div class="ek-card overflow-hidden">
                <div class="ek-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h2 class="ek-form-section-title mb-0">
                            <i class="bi bi-file-earmark-spreadsheet me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                            Hasil Rekap {{ ucfirst($jenisLabel) }}
                        </h2>
                        <x-badge
                            variant="accent"
                            icon="bi-check2-circle"
                            :label="$totalRows . ' baris'"
                        />
                    </div>

                    <div style="max-width: 260px; width: 100%;">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white">
                                <i class="bi bi-search text-muted" aria-hidden="true"></i>
                            </span>
                            <input
                                id="ekRekapSearch"
                                type="search"
                                class="form-control"
                                placeholder="Saring baris hasil..."
                                aria-label="Saring baris hasil rekap"
                            >
                        </div>
                    </div>
                </div>

                <div id="ekRekapTableWrap" class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 3.5rem;">No.</th>
                                @foreach ($columns as $col)
                                    <th>{{ $formatHeader($col) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $idx => $row)
                                @php
                                    $searchBlob = mb_strtolower(implode(' ', array_map(
                                        static fn ($v) => is_scalar($v) ? (string) $v : '',
                                        array_values($row)
                                    )));
                                @endphp
                                <tr data-ek-rekap-row data-search="{{ $searchBlob }}">
                                    <td class="small" style="color: var(--ek-text-muted);">{{ $idx + 1 }}</td>
                                    @foreach ($columns as $col)
                                        @php $cell = $row[$col] ?? null; @endphp
                                        <td class="small">
                                            @if ($cell === null || $cell === '')
                                                <span style="color: var(--ek-text-muted);">—</span>
                                            @elseif (is_bool($cell))
                                                <x-badge
                                                    :variant="$cell ? 'accent' : 'neutral'"
                                                    :label="$cell ? 'Ya' : 'Tidak'"
                                                />
                                            @else
                                                {{ $cell }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div id="ekRekapNoMatch" class="d-none p-3">
                    <x-empty-state
                        icon="bi-search"
                        title="Tidak ada baris yang cocok"
                        description="Coba ubah kata kunci penyaringan pada hasil rekap."
                    />
                </div>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('ekRekapSearch');
    const tableWrap = document.getElementById('ekRekapTableWrap');
    const noMatchBox = document.getElementById('ekRekapNoMatch');
    const rows = Array.from(document.querySelectorAll('[data-ek-rekap-row]'));

    if (!searchInput || rows.length === 0) {
        return;
    }

    searchInput.addEventListener('input', () => {
        const query = searchInput.value.trim().toLowerCase();
        let visible = 0;

        rows.forEach((row) => {
            const match = query === '' || (row.dataset.search || '').includes(query);
            row.classList.toggle('d-none', !match);
            if (match) {
                visible++;
            }
        });

        if (tableWrap) {
            tableWrap.classList.toggle('d-none', visible === 0);
        }
        if (noMatchBox) {
            noMatchBox.classList.toggle('d-none', visible > 0);
        }
    });
});
</script>
@endpush