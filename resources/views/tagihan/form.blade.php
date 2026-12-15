@extends('layouts.app')

@php
    $resolvedMode = $mode ?? 'real';
    $resolvedTahunAjaran = $tahunAjaran ?? null;
    $item = is_array($item ?? null) ? $item : [];
    $options = is_array($options ?? null) ? $options : [];
    $pendaftaranOptions = is_array($options['id_pendaftaran'] ?? null) ? $options['id_pendaftaran'] : [];
    $jenisOptions = is_array($options['jenis_tagihan'] ?? null) ? $options['jenis_tagihan'] : [];

    $isEdit = !empty($item['id_tagihan']);
    $pageTitle = $isEdit ? 'Edit Tagihan' : 'Tambah Tagihan';

    $selectedPendaftaran = (string) old('id_pendaftaran', $item['id_pendaftaran'] ?? '');
    $selectedJenis = (string) old('jenis_tagihan', $item['jenis_tagihan'] ?? '');
    $nominalValue = (string) old('nominal', $item['nominal'] ?? '');
    $periodeValue = (string) old('periode', $item['periode'] ?? '');
    $tanggalTagihanValue = (string) old('tanggal_tagihan', $item['tanggal_tagihan'] ?? '');
    $jatuhTempoValue = (string) old('jatuh_tempo', $item['jatuh_tempo'] ?? '');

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
@endphp

@section('title', $pageTitle . ' — EkskulKu')

@section('content')
    <x-page-header
        :title="$pageTitle"
        :subtitle="$isEdit
            ? 'Perbarui rincian tagihan, nominal, periode, atau tanggal jatuh tempo.'
            : 'Buat tagihan baru untuk pendaftaran ekstrakurikuler yang sudah disetujui.'"
        :back-url="route('tagihan.index')"
        back-label="Kembali ke Daftar Tagihan"
    >
        @if ($isEdit)
            <x-slot:actions>
                <a
                    href="{{ route('pembayaran.index', ['tagihan' => $item['id_tagihan']]) }}"
                    class="btn btn-outline-primary btn-sm px-3 d-inline-flex align-items-center gap-1"
                >
                    <i class="bi bi-cash-stack" aria-hidden="true"></i>
                    <span>Lihat Pembayaran</span>
                </a>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if ($resolvedMode === 'mock')
        <x-alert type="warning" :dismissible="false" class="mb-3">
            <strong>MODE MOCK — data simulasi.</strong>
            Form berjalan dalam mode simulasi lokal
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

    <form
        method="POST"
        action="{{ $isEdit ? route('tagihan.update', ['tagihan' => $item['id_tagihan']]) : route('tagihan.store') }}"
    >
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <div class="ek-card">
            <div class="ek-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="ek-form-section-title">
                    <i class="bi bi-receipt me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                    Informasi Tagihan
                </h2>

                @if ($isEdit && !empty($item['status_tagihan']))
                    <x-badge :status="$item['status_tagihan']" />
                @endif
            </div>

            <div class="p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-12 col-lg-6">
                        <label for="id_pendaftaran" class="form-label small fw-semibold ek-heading mb-1">
                            Pendaftaran Disetujui <span class="text-danger">*</span>
                        </label>
                        <select
                            id="id_pendaftaran"
                            name="id_pendaftaran"
                            class="form-select @error('id_pendaftaran') is-invalid @enderror"
                            required
                        >
                            <option value="">Pilih pendaftaran disetujui</option>
                            @foreach ($pendaftaranOptions as $opt)
                                <option
                                    value="{{ $opt['value'] ?? '' }}"
                                    @selected($selectedPendaftaran === (string) ($opt['value'] ?? ''))
                                >
                                    {{ $opt['label'] ?? '—' }}
                                </option>
                            @endforeach
                        </select>
                        <x-field-error field="id_pendaftaran" />
                        @if ($pendaftaranOptions === [])
                            <div class="form-text">Belum ada pilihan pendaftaran berstatus disetujui.</div>
                        @elseif ($isEdit)
                            <div class="form-text">
                                Tagihan yang sudah memiliki catatan pembayaran tidak dapat dipindahkan ke pendaftaran lain.
                            </div>
                        @endif
                    </div>

                    <div class="col-12 col-lg-6">
                        <label for="jenis_tagihan" class="form-label small fw-semibold ek-heading mb-1">
                            Jenis Tagihan <span class="text-danger">*</span>
                        </label>
                        <select
                            id="jenis_tagihan"
                            name="jenis_tagihan"
                            class="form-select @error('jenis_tagihan') is-invalid @enderror"
                            required
                        >
                            <option value="">Pilih jenis tagihan</option>
                            @foreach ($jenisOptions as $opt)
                                <option
                                    value="{{ $opt['value'] ?? '' }}"
                                    @selected($selectedJenis === (string) ($opt['value'] ?? ''))
                                >
                                    {{ $opt['label'] ?? '—' }}
                                </option>
                            @endforeach
                        </select>
                        <x-field-error field="jenis_tagihan" />
                        @if ($jenisOptions === [])
                            <div class="form-text">Daftar jenis tagihan belum tersedia.</div>
                        @endif
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="nominal" class="form-label small fw-semibold ek-heading mb-1">
                            Nominal (Rp) <span class="text-danger">*</span>
                        </label>
                        <div class="input-group @error('nominal') has-validation @enderror">
                            <span class="input-group-text">Rp</span>
                            <input
                                id="nominal"
                                type="text"
                                name="nominal"
                                inputmode="decimal"
                                value="{{ $nominalValue }}"
                                class="form-control @error('nominal') is-invalid @enderror"
                                placeholder="Contoh: 50000.00"
                                required
                            >
                        </div>
                        <x-field-error field="nominal" />
                        <div class="form-text">
                            Gunakan angka positif tanpa pemisah ribuan, maksimal 2 desimal (contoh: <code>50000.00</code>).
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="periode" class="form-label small fw-semibold ek-heading mb-1">
                            Periode <span class="text-danger">*</span>
                        </label>
                        <input
                            id="periode"
                            type="text"
                            name="periode"
                            maxlength="30"
                            value="{{ $periodeValue }}"
                            class="form-control @error('periode') is-invalid @enderror"
                            placeholder="Contoh: 2026-08 atau Semester Ganjil"
                            required
                        >
                        <x-field-error field="periode" />
                        <div class="form-text">
                            Kombinasi pendaftaran, jenis tagihan, dan periode harus unik (maksimal 30 karakter).
                        </div>
                    </div>

                    <div class="col-12 col-sm-6">
                        <label for="tanggal_tagihan" class="form-label small fw-semibold ek-heading mb-1">
                            Tanggal Tagihan <span class="text-danger">*</span>
                        </label>
                        <input
                            id="tanggal_tagihan"
                            type="date"
                            name="tanggal_tagihan"
                            value="{{ $tanggalTagihanValue }}"
                            class="form-control @error('tanggal_tagihan') is-invalid @enderror"
                            required
                        >
                        <x-field-error field="tanggal_tagihan" />
                    </div>

                    <div class="col-12 col-sm-6">
                        <label for="jatuh_tempo" class="form-label small fw-semibold ek-heading mb-1">
                            Jatuh Tempo <span class="text-danger">*</span>
                        </label>
                        <input
                            id="jatuh_tempo"
                            type="date"
                            name="jatuh_tempo"
                            value="{{ $jatuhTempoValue }}"
                            class="form-control @error('jatuh_tempo') is-invalid @enderror"
                            required
                        >
                        <x-field-error field="jatuh_tempo" />
                        <div class="form-text">Tanggal jatuh tempo harus sama atau setelah tanggal tagihan.</div>
                    </div>

                    @if ($isEdit && (isset($item['total_terverifikasi']) || isset($item['sisa_tagihan'])))
                        <div class="col-12">
                            <div class="ek-highlight-soft rounded p-3 small d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex flex-wrap align-items-center gap-3">
                                    @if (isset($item['total_terverifikasi']))
                                        <span>
                                            Total terverifikasi:
                                            <strong class="ek-heading">{{ $formatRupiah($item['total_terverifikasi']) }}</strong>
                                        </span>
                                    @endif
                                    @if (isset($item['sisa_tagihan']))
                                        <span>
                                            Sisa tagihan:
                                            <strong class="ek-heading">{{ $formatRupiah($item['sisa_tagihan']) }}</strong>
                                        </span>
                                    @endif
                                </div>
                                <span style="color: var(--ek-text-muted);">
                                    Nominal baru tidak boleh lebih kecil dari total pembayaran terverifikasi.
                                </span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="d-flex flex-column-reverse flex-sm-row justify-content-sm-end gap-2 mt-3">
            <a href="{{ route('tagihan.index') }}" class="btn btn-outline-secondary px-3">
                Batal
            </a>
            <button type="submit" class="btn btn-primary px-3 d-inline-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-check-lg" aria-hidden="true"></i>
                <span>{{ $isEdit ? 'Simpan Perubahan' : 'Buat Tagihan' }}</span>
            </button>
        </div>
    </form>
@endsection
