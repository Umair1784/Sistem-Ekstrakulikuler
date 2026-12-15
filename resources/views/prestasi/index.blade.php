@extends('layouts.app')

@section('title', 'Data Prestasi — EkskulKu')

@section('content')
    @php
        $role = $viewer->role ?? null;
        $canManage = in_array($role, ['admin', 'pembina'], true);

        $subtitle = match ($role) {
            'admin' => 'Kelola dan pantau seluruh data pencapaian prestasi siswa dalam perlombaan.',
            'pembina' => 'Kelola data pencapaian prestasi siswa pada perlombaan ekstrakurikuler binaan.',
            'siswa' => 'Pantau daftar pencapaian prestasi perlombaan yang telah diraih.',
            'orang_tua' => 'Pantau catatan pencapaian prestasi perlombaan anak Anda.',
            default => 'Daftar pencapaian siswa dalam berbagai ajang perlombaan.',
        };

        $totalCount = $rows->count();
        $withCertCount = $rows->filter(fn ($p) => !empty($p->sertifikat))->count();
        $uniqueLomba = $rows->pluck('lomba.nama_lomba')
            ->filter(fn ($nama) => trim((string) $nama) !== '')
            ->unique()
            ->sort()
            ->values();
        $lombaCount = $uniqueLomba->count();

        $resolveJuaraVariant = static function (?string $juara): string {
            $lower = mb_strtolower(trim((string) $juara));
            if (str_contains($lower, '1') || str_contains($lower, 'emas') || str_contains($lower, 'umum')) {
                return 'accent';
            }
            if (str_contains($lower, '2') || str_contains($lower, '3') || str_contains($lower, 'perak') || str_contains($lower, 'perunggu')) {
                return 'info';
            }
            return 'neutral';
        };
    @endphp

    <x-page-header
        title="Data Prestasi"
        :subtitle="$subtitle"
    >
        @if ($canManage)
            <x-slot:actions>
                <a href="{{ route('prestasi.create') }}" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Tambah Prestasi</span>
                </a>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if (session('success'))
        <div class="alert alert-success d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <section aria-label="Ringkasan data prestasi" class="mb-4">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-2">
            <div class="col">
                <x-stat-card
                    label="Total Prestasi"
                    :value="$totalCount"
                    icon="bi-trophy-fill"
                    tone="primary"
                    hint="Seluruh catatan pencapaian perlombaan"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Bersertifikat"
                    :value="$withCertCount"
                    icon="bi-file-earmark-check-fill"
                    tone="accent"
                    hint="Prestasi dengan dokumen sertifikat terunggah"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Ajang Perlombaan"
                    :value="$lombaCount"
                    icon="bi-award-fill"
                    tone="midnight"
                    hint="Jumlah kompetisi berbeda yang diikuti"
                />
            </div>
        </div>
    </section>

    <section aria-label="Daftar data prestasi">
        @if ($rows->isEmpty())
            <x-empty-state
                icon="bi-trophy"
                title="Belum ada data prestasi"
                :description="$canManage
                    ? 'Belum ada catatan prestasi siswa. Tambahkan data prestasi baru untuk mendokumentasikan pencapaian.'
                    : 'Belum ada data prestasi yang tersedia untuk ditampilkan saat ini.'"
                :action-label="$canManage ? 'Tambah Prestasi' : null"
                :action-href="$canManage ? route('prestasi.create') : null"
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
                                    id="ekPrestasiSearch"
                                    type="search"
                                    class="form-control"
                                    placeholder="Cari nama siswa, lomba, juara, atau keterangan..."
                                    aria-label="Cari data prestasi"
                                >
                            </div>
                        </div>

                        <div class="col-12 col-sm-6 col-md-4 col-lg-4">
                            <select id="ekPrestasiFilterLomba" class="form-select form-select-sm" aria-label="Filter ajang lomba">
                                <option value="">Semua Lomba ({{ $totalCount }})</option>
                                @foreach ($uniqueLomba as $namaLomba)
                                    <option value="{{ mb_strtolower($namaLomba) }}">{{ $namaLomba }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-sm-6 col-md-2 col-lg-3 text-md-end">
                            <span id="ekPrestasiCountLabel" class="small" style="color: var(--ek-text-muted);">
                                Menampilkan <strong>{{ $totalCount }}</strong> prestasi
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div id="ekPrestasiTableCard" class="ek-card overflow-hidden">
                <div class="ek-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h2 class="ek-form-section-title mb-0">
                        <i class="bi bi-trophy me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                        Daftar Pencapaian Siswa
                    </h2>
                    <span class="small" style="color: var(--ek-text-muted);">
                        Total {{ $totalCount }} data tercatat
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 3.5rem;">No.</th>
                                <th>Nama Siswa</th>
                                <th>Nama Lomba</th>
                                <th>Tanggal Lomba</th>
                                <th>Juara</th>
                                <th>Sertifikat</th>
                                <th>Keterangan</th>
                                @if ($canManage)
                                    <th class="text-end">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $index => $prestasi)
                                @php
                                    $namaSiswa = $prestasi->siswa?->nama ?? '-';
                                    $namaLomba = $prestasi->lomba?->nama_lomba ?? '-';
                                    $tanggalLomba = $prestasi->lomba?->tanggal?->format('d M Y') ?? '—';
                                    $juara = $prestasi->juara ?? '-';
                                    $keterangan = trim((string) ($prestasi->keterangan ?? ''));

                                    $lombaKey = mb_strtolower(trim((string) ($prestasi->lomba?->nama_lomba ?? '')));
                                    $searchText = mb_strtolower(trim(
                                        $namaSiswa . ' ' .
                                        $namaLomba . ' ' .
                                        $juara . ' ' .
                                        $keterangan
                                    ));
                                @endphp

                                <tr
                                    data-ek-prestasi-row
                                    data-search="{{ $searchText }}"
                                    data-lomba="{{ $lombaKey }}"
                                >
                                    <td class="small" style="color: var(--ek-text-muted);">
                                        {{ $index + 1 }}
                                    </td>
                                    <td>
                                        <span class="fw-semibold ek-heading">{{ $namaSiswa }}</span>
                                    </td>
                                    <td>
                                        <span class="small fw-medium">{{ $namaLomba }}</span>
                                    </td>
                                    <td>
                                        <span class="small" style="color: var(--ek-text-muted);">
                                            <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>{{ $tanggalLomba }}
                                        </span>
                                    </td>
                                    <td>
                                        <x-badge
                                            :variant="$resolveJuaraVariant($juara)"
                                            icon="bi-award"
                                            :label="$juara"
                                        />
                                    </td>
                                    <td>
                                        @if ($prestasi->sertifikat)
                                            <a
                                                href="{{ route('prestasi.sertifikat', $prestasi->id_prestasi) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="btn btn-sm btn-outline-secondary py-1 px-2 d-inline-flex align-items-center gap-1"
                                            >
                                                <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i>
                                                <span>Lihat</span>
                                            </a>
                                        @else
                                            <span class="small" style="color: var(--ek-text-muted);">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="small" style="color: var(--ek-text-body);">
                                            {{ $keterangan !== '' ? $keterangan : '—' }}
                                        </span>
                                    </td>

                                    @if ($canManage)
                                        <td class="text-end">
                                            <a
                                                href="{{ route('prestasi.edit', $prestasi->id_prestasi) }}"
                                                class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1"
                                            >
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                <span>Edit</span>
                                            </a>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="ekPrestasiNoMatch" class="d-none mt-3">
                <x-empty-state
                    icon="bi-search"
                    title="Tidak ada data prestasi yang cocok"
                    description="Coba ubah kata kunci pencarian atau pilih filter ajang perlombaan yang berbeda."
                />
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('ekPrestasiSearch');
    const lombaSelect = document.getElementById('ekPrestasiFilterLomba');
    const countLabel = document.getElementById('ekPrestasiCountLabel');
    const tableCard = document.getElementById('ekPrestasiTableCard');
    const noMatchBox = document.getElementById('ekPrestasiNoMatch');
    const tableRows = Array.from(document.querySelectorAll('[data-ek-prestasi-row]'));

    if (!searchInput || !lombaSelect || tableRows.length === 0) {
        return;
    }

    const total = tableRows.length;

    const applyFilter = () => {
        const query = searchInput.value.trim().toLowerCase();
        const lomba = lombaSelect.value;
        let visible = 0;

        tableRows.forEach((row) => {
            const matchSearch = query === '' || (row.dataset.search || '').includes(query);
            const matchLomba = lomba === '' || row.dataset.lomba === lomba;
            const show = matchSearch && matchLomba;

            row.classList.toggle('d-none', !show);
            if (show) {
                visible++;
            }
        });

        if (tableCard) {
            tableCard.classList.toggle('d-none', visible === 0);
        }

        if (noMatchBox) {
            noMatchBox.classList.toggle('d-none', visible > 0);
        }

        if (countLabel) {
            countLabel.innerHTML = visible === total
                ? `Menampilkan <strong>${total}</strong> prestasi`
                : `Menampilkan <strong>${visible}</strong> dari ${total} prestasi`;
        }
    };

    searchInput.addEventListener('input', applyFilter);
    lombaSelect.addEventListener('change', applyFilter);
});
</script>
@endpush