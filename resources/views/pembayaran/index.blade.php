@extends('layouts.app')

@section('title', 'Pembayaran Tagihan — EkskulKu')

@section('content')
    @php
        $resolvedMode = $mode ?? 'real';
        $resolvedTahunAjaran = $tahunAjaran ?? null;
        $tagihan = is_array($tagihan ?? null) ? $tagihan : null;
        $rows = is_array($rows ?? null) ? $rows : [];
        $options = is_array($options ?? null) ? $options : [];
        $metodeOptions = is_array($options['metode_pembayaran'] ?? null) ? $options['metode_pembayaran'] : [];
        $anak = is_array($anak ?? null) ? $anak : [];
        $anakAktif = is_array($anakAktif ?? null) ? $anakAktif : null;
        $role = $viewer['role'] ?? null;
        $isAdmin = $role === 'admin';
        $isOrangTua = $role === 'orang_tua';

        $subtitle = match ($role) {
            'admin' => 'Catat pembayaran baru, verifikasi pembayaran masuk, dan pantau sisa tagihan.',
            'siswa' => 'Lihat rincian tagihan, riwayat pembayaran, dan status verifikasi Anda.',
            'orang_tua' => 'Lihat rincian tagihan serta riwayat pembayaran anak yang sedang dipilih.',
            default => 'Riwayat pembayaran tagihan ekstrakurikuler.',
        };

        $formatRupiah = static function (mixed $amount): string {
            if ($amount === null) {
                return '—';
            }

            $str = trim((string) $amount);
            if ($str === '' || ! preg_match('/^\d+(?:\.(\d{1,2}))?$/', $str, $matches)) {
                return '—';
            }

            [$whole] = explode('.', $str);
            $frac = str_pad($matches[1] ?? '', 2, '0', STR_PAD_RIGHT);
            $cents = ((int) $whole * 100) + (int) $frac;
            $formattedWhole = number_format(intdiv($cents, 100), 0, ',', '.');
            $rem = $cents % 100;

            return $rem > 0
                ? 'Rp ' . $formattedWhole . ',' . str_pad((string) $rem, 2, '0', STR_PAD_LEFT)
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

        $tagihanId = $tagihan['id_tagihan'] ?? null;
        $totalRows = count($rows);
        $menungguCount = 0;
        $terverifikasiCount = 0;
        $ditolakCount = 0;

        foreach ($rows as $row) {
            match ($row['status_verifikasi'] ?? null) {
                'menunggu' => $menungguCount++,
                'terverifikasi' => $terverifikasiCount++,
                'ditolak' => $ditolakCount++,
                default => null,
            };
        }

        $pageTitle = $tagihanId !== null && $tagihanId !== ''
            ? 'Pembayaran Tagihan #' . $tagihanId
            : 'Pembayaran Tagihan';
    @endphp

    <x-page-header
        :title="$pageTitle"
        :subtitle="$subtitle"
        :back-url="route('tagihan.index')"
        back-label="Kembali ke Daftar Tagihan"
    >
        @if ($isAdmin && $tagihanId !== null && $tagihanId !== '' && Route::has('tagihan.edit'))
            <x-slot:actions>
                <a
                    href="{{ route('tagihan.edit', ['tagihan' => $tagihanId]) }}"
                    class="btn btn-outline-secondary btn-sm px-3 d-inline-flex align-items-center gap-1"
                >
                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    <span>Edit Tagihan</span>
                </a>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if ($resolvedMode === 'mock')
        <x-alert type="warning" :dismissible="false" class="mb-3">
            <strong>MODE MOCK — data simulasi.</strong>
            Riwayat dan status pembayaran pada halaman ini merupakan simulasi lokal
            @if (!empty($resolvedTahunAjaran))
                (Tahun Ajaran {{ $resolvedTahunAjaran }}).
            @endif
        </x-alert>
    @endif

    @if (isset($errors) && $errors->has('business'))
        <x-alert type="danger" :dismissible="false" class="mb-3">
            {{ $errors->first('business') }}
        </x-alert>
    @endif

    @if (isset($errors) && $errors->has('keputusan'))
        <x-alert type="danger" :dismissible="false" class="mb-3">
            {{ $errors->first('keputusan') }}
        </x-alert>
    @endif

    @if ($isOrangTua && $anakAktif !== null)
        <div class="ek-child-active-box p-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="small">
                <span style="color: var(--ek-text-muted);">Menampilkan pembayaran untuk anak aktif:</span>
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

    @if ($isOrangTua && ($anak === [] || $anakAktif === null))
        <x-empty-state
            icon="bi-people"
            title="Belum ada anak yang terhubung"
            description="Akun Orang Tua Anda belum memiliki data anak yang terhubung atau belum ada anak yang dipilih."
            action-label="Ke Dashboard"
            :action-href="route('dashboard')"
        />
    @elseif ($tagihan === null)
        <x-empty-state
            icon="bi-receipt-cutoff"
            title="Detail tagihan belum tersedia"
            description="Data tagihan tidak ditemukan atau belum dimuat pada tampilan ini."
            action-label="Kembali ke Daftar Tagihan"
            :action-href="route('tagihan.index')"
        />
    @else
        {{-- Ringkasan Detail Tagihan --}}
        <section aria-label="Ringkasan tagihan terkait" class="mb-4">
            <div class="ek-card mb-3">
                <div class="ek-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <h2 class="ek-form-section-title">
                            <i class="bi bi-receipt me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                            {{ ($tagihan['nama_siswa'] ?? '') !== '' ? $tagihan['nama_siswa'] : 'Siswa' }}
                            <span class="text-muted fw-normal mx-1">•</span>
                            <span>{{ ($tagihan['nama_ekskul'] ?? '') !== '' ? $tagihan['nama_ekskul'] : 'Ekstrakurikuler' }}</span>
                        </h2>
                    </div>
                    <x-badge :status="$tagihan['status_tagihan'] ?? null" />
                </div>

                <div class="p-3 p-md-4">
                    <div class="row g-3 small">
                        <div class="col-6 col-md-3">
                            <div style="color: var(--ek-text-muted);">Jenis Tagihan</div>
                            <div class="fw-semibold ek-heading text-capitalize mt-1">
                                {{ ($tagihan['jenis_tagihan'] ?? '') !== '' ? $tagihan['jenis_tagihan'] : '—' }}
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div style="color: var(--ek-text-muted);">Periode</div>
                            <div class="fw-semibold ek-heading mt-1">
                                {{ ($tagihan['periode'] ?? '') !== '' ? $tagihan['periode'] : '—' }}
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div style="color: var(--ek-text-muted);">Tanggal Tagihan</div>
                            <div class="fw-semibold ek-heading mt-1">
                                {{ $formatDate($tagihan['tanggal_tagihan'] ?? null) }}
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div style="color: var(--ek-text-muted);">Jatuh Tempo</div>
                            <div class="fw-semibold ek-heading mt-1">
                                {{ $formatDate($tagihan['jatuh_tempo'] ?? null) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row row-cols-1 row-cols-md-3 g-2">
                <div class="col">
                    <x-stat-card
                        label="Nominal Tagihan"
                        :value="$formatRupiah($tagihan['nominal'] ?? null)"
                        icon="bi-receipt"
                        tone="primary"
                        hint="Total kewajiban tagihan"
                    />
                </div>
                <div class="col">
                    <x-stat-card
                        label="Total Terverifikasi"
                        :value="$formatRupiah($tagihan['total_terverifikasi'] ?? null)"
                        icon="bi-patch-check-fill"
                        tone="success"
                        hint="Pembayaran berstatus terverifikasi"
                    />
                </div>
                <div class="col">
                    <x-stat-card
                        label="Sisa Tagihan"
                        :value="$formatRupiah($tagihan['sisa_tagihan'] ?? null)"
                        icon="bi-wallet2"
                        :tone="($tagihan['status_tagihan'] ?? null) === 'lunas' ? 'success' : 'danger'"
                        hint="Menunggu/ditolak tidak mengurangi sisa"
                    />
                </div>
            </div>
        </section>

        {{-- Form Catat Pembayaran (khusus Admin) --}}
        @if ($isAdmin && $tagihanId !== null && $tagihanId !== '')
            <section aria-labelledby="catatPembayaranTitle" class="mb-4">
                <div class="ek-card">
                    <div class="ek-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h2 id="catatPembayaranTitle" class="ek-form-section-title">
                            <i class="bi bi-plus-circle me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                            Catat Pembayaran Baru
                        </h2>
                        <span class="small" style="color: var(--ek-text-muted);">Status awal: Menunggu Verifikasi</span>
                    </div>

                    <div class="p-3 p-md-4">
                        @if ($metodeOptions === [])
                            <x-alert type="info" :dismissible="false" class="mb-0">
                                Pilihan metode pembayaran belum tersedia sehingga form pencatatan belum dapat dikirim.
                            </x-alert>
                        @else
                            <form method="POST" action="{{ route('pembayaran.store', ['tagihan' => $tagihanId]) }}">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-12 col-md-6 col-lg-4">
                                        <label for="jumlah_bayar" class="form-label small fw-semibold ek-heading mb-1">
                                            Jumlah Bayar (Rp) <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group @error('jumlah_bayar') has-validation @enderror">
                                            <span class="input-group-text">Rp</span>
                                            <input
                                                id="jumlah_bayar"
                                                type="text"
                                                name="jumlah_bayar"
                                                inputmode="decimal"
                                                value="{{ old('jumlah_bayar', '') }}"
                                                class="form-control @error('jumlah_bayar') is-invalid @enderror"
                                                placeholder="Contoh: 25000.00"
                                                required
                                            >
                                        </div>
                                        <x-field-error field="jumlah_bayar" />
                                        <div class="form-text">
                                            Angka positif tanpa pemisah ribuan, maks 2 desimal.
                                        </div>
                                    </div>

                                    <div class="col-12 col-md-6 col-lg-4">
                                        <label for="metode_pembayaran" class="form-label small fw-semibold ek-heading mb-1">
                                            Metode Pembayaran <span class="text-danger">*</span>
                                        </label>
                                        <select
                                            id="metode_pembayaran"
                                            name="metode_pembayaran"
                                            class="form-select @error('metode_pembayaran') is-invalid @enderror"
                                            required
                                        >
                                            <option value="">Pilih metode pembayaran</option>
                                            @foreach ($metodeOptions as $opt)
                                                <option
                                                    value="{{ $opt['value'] ?? '' }}"
                                                    @selected((string) old('metode_pembayaran', '') === (string) ($opt['value'] ?? ''))
                                                >
                                                    {{ $opt['label'] ?? '—' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <x-field-error field="metode_pembayaran" />
                                    </div>

                                    <div class="col-12 col-md-6 col-lg-4">
                                        <label for="tanggal_bayar" class="form-label small fw-semibold ek-heading mb-1">
                                            Tanggal Bayar <span class="fw-normal text-muted">(opsional)</span>
                                        </label>
                                        <input
                                            id="tanggal_bayar"
                                            type="datetime-local"
                                            name="tanggal_bayar"
                                            value="{{ old('tanggal_bayar', '') }}"
                                            class="form-control @error('tanggal_bayar') is-invalid @enderror"
                                        >
                                        <x-field-error field="tanggal_bayar" />
                                        <div class="form-text">Kosongkan untuk memakai waktu server saat ini.</div>
                                    </div>

                                    <div class="col-12">
                                        <label for="keterangan" class="form-label small fw-semibold ek-heading mb-1">
                                            Keterangan <span class="fw-normal text-muted">(opsional)</span>
                                        </label>
                                        <input
                                            id="keterangan"
                                            type="text"
                                            name="keterangan"
                                            value="{{ old('keterangan', '') }}"
                                            class="form-control @error('keterangan') is-invalid @enderror"
                                            placeholder="Catatan singkat pembayaran, mis. cicilan pertama atau nomor referensi"
                                        >
                                        <x-field-error field="keterangan" />
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end mt-3">
                                    <button type="submit" class="btn btn-primary px-3 d-inline-flex align-items-center gap-2">
                                        <i class="bi bi-save" aria-hidden="true"></i>
                                        <span>Catat Pembayaran</span>
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        {{-- Daftar Riwayat Pembayaran --}}
        <section aria-label="Daftar riwayat pembayaran">
            @if ($rows === [])
                <x-empty-state
                    icon="bi-cash-stack"
                    title="Belum ada catatan pembayaran"
                    :description="$isAdmin
                        ? 'Belum ada pembayaran yang dicatat untuk tagihan ini. Gunakan formulir di atas untuk mencatat pembayaran.'
                        : 'Belum ada riwayat pembayaran yang tercatat untuk tagihan ini.'"
                />
            @else
                <div class="ek-card mb-3">
                    <div class="p-3">
                        <div class="row g-2 align-items-center">
                            <div class="col-12 col-sm-6 col-md-4">
                                <select id="ekPembayaranFilterStatus" class="form-select form-select-sm" aria-label="Filter status verifikasi">
                                    <option value="">Semua Status ({{ $totalRows }})</option>
                                    <option value="menunggu">Menunggu ({{ $menungguCount }})</option>
                                    <option value="terverifikasi">Terverifikasi ({{ $terverifikasiCount }})</option>
                                    <option value="ditolak">Ditolak ({{ $ditolakCount }})</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-8 text-sm-end">
                                <span id="ekPembayaranCountLabel" class="small" style="color: var(--ek-text-muted);">
                                    Menampilkan <strong>{{ $totalRows }}</strong> catatan pembayaran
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
                                    <th scope="col">ID</th>
                                    <th scope="col">Tanggal Bayar</th>
                                    <th scope="col">Jumlah Bayar</th>
                                    <th scope="col">Metode</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Verifikator</th>
                                    <th scope="col">Keterangan</th>
                                    @if ($isAdmin)
                                        <th scope="col" class="text-end">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    @php
                                        $idPembayaran = $row['id_pembayaran'] ?? null;
                                        $statusVerifikasi = $row['status_verifikasi'] ?? null;
                                        $metode = $row['metode_pembayaran'] ?? null;
                                        $idVerifikator = $row['id_verifikator'] ?? null;
                                        $keteranganRow = $row['keterangan'] ?? null;
                                    @endphp
                                    <tr
                                        data-ek-pembayaran-row
                                        data-status="{{ $statusVerifikasi ?? '' }}"
                                    >
                                        <td class="text-nowrap fw-semibold">#{{ $idPembayaran ?? '—' }}</td>
                                        <td class="text-nowrap" @if (!empty($row['tanggal_bayar'])) title="{{ $row['tanggal_bayar'] }}" @endif>
                                            {{ $formatTimestamp($row['tanggal_bayar'] ?? null) }}
                                        </td>
                                        <td class="text-nowrap fw-semibold ek-heading">
                                            {{ $formatRupiah($row['jumlah_bayar'] ?? null) }}
                                        </td>
                                        <td class="text-nowrap text-capitalize">
                                            {{ ($metode ?? '') !== '' ? $metode : '—' }}
                                        </td>
                                        <td class="text-nowrap">
                                            <x-badge :status="$statusVerifikasi" />
                                        </td>
                                        <td class="text-nowrap">
                                            {{ $idVerifikator !== null && $idVerifikator !== '' ? 'User #' . $idVerifikator : '—' }}
                                        </td>
                                        <td>
                                            {{ ($keteranganRow ?? '') !== '' ? $keteranganRow : '—' }}
                                        </td>
                                        @if ($isAdmin)
                                            <td class="text-end text-nowrap">
                                                @if ($statusVerifikasi === 'menunggu' && $idPembayaran !== null && $idPembayaran !== '')
                                                    <div class="d-inline-flex flex-wrap align-items-center justify-content-end gap-1">
                                                        <form
                                                            method="POST"
                                                            action="{{ route('pembayaran.verifikasi', ['pembayaran' => $idPembayaran]) }}"
                                                            class="d-inline"
                                                        >
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="keputusan" value="terverifikasi">
                                                            <button type="submit" class="btn btn-sm btn-success py-1 px-2 d-inline-flex align-items-center gap-1">
                                                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                                                                <span>Verifikasi</span>
                                                            </button>
                                                        </form>

                                                        <form
                                                            method="POST"
                                                            action="{{ route('pembayaran.verifikasi', ['pembayaran' => $idPembayaran]) }}"
                                                            class="d-inline"
                                                        >
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="keputusan" value="ditolak">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2 d-inline-flex align-items-center gap-1">
                                                                <i class="bi bi-x-lg" aria-hidden="true"></i>
                                                                <span>Tolak</span>
                                                            </button>
                                                        </form>
                                                    </div>
                                                @else
                                                    <span class="small" style="color: var(--ek-text-muted);">Final</span>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach

                                <tr id="ekPembayaranNoMatch" class="d-none">
                                    <td colspan="{{ $isAdmin ? 8 : 7 }}" class="text-center py-4 small" style="color: var(--ek-text-muted);">
                                        <i class="bi bi-search me-1" aria-hidden="true"></i>
                                        Tidak ada catatan pembayaran dengan status tersebut.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>
    @endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const statusSelect = document.getElementById('ekPembayaranFilterStatus');
    const countLabel = document.getElementById('ekPembayaranCountLabel');
    const noMatchRow = document.getElementById('ekPembayaranNoMatch');
    const rows = Array.from(document.querySelectorAll('[data-ek-pembayaran-row]'));

    if (!statusSelect || rows.length === 0) {
        return;
    }

    const total = rows.length;

    statusSelect.addEventListener('change', () => {
        const status = statusSelect.value;
        let visible = 0;

        rows.forEach((row) => {
            const show = status === '' || row.dataset.status === status;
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
                ? `Menampilkan <strong>${total}</strong> catatan pembayaran`
                : `Menampilkan <strong>${visible}</strong> dari ${total} catatan pembayaran`;
        }
    });
});
</script>
@endpush
