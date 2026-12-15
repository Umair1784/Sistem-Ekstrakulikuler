@extends('layouts.app')

@php
    $resolvedMode = $mode ?? 'real';
    $resolvedTahunAjaran = $tahunAjaran ?? null;
    $item = is_array($item ?? null) ? $item : [];
    $options = is_array($options ?? null) ? $options : [];
    $ekskulOptions = is_array($options['id_ekskul'] ?? null) ? $options['id_ekskul'] : [];

    $role = $viewer['role'] ?? null;
    $isAdmin = $role === 'admin';
    $isPembina = $role === 'pembina';
    $isEdit = !empty($item['id_lomba']);
    $pageTitle = $isEdit ? 'Edit Lomba' : 'Tambah Lomba';

    $selectedEkskul = (string) old('id_ekskul', $item['id_ekskul'] ?? '');
    $namaLombaValue = (string) old('nama_lomba', $item['nama_lomba'] ?? '');
    $tanggalValue = (string) old('tanggal', $item['tanggal'] ?? '');
    $tingkatValue = (string) old('tingkat', $item['tingkat'] ?? '');
    $lokasiValue = (string) old('lokasi', $item['lokasi'] ?? '');
    $deskripsiValue = (string) old('deskripsi', $item['deskripsi'] ?? '');
@endphp

@section('title', $pageTitle . ' — EkskulKu')

@section('content')
    <x-page-header
        :title="$pageTitle"
        :subtitle="$isEdit
            ? 'Perbarui informasi perlombaan, sasaran ekstrakurikuler, tanggal, atau lokasi.'
            : 'Lengkapi informasi perlombaan baru sesuai kewenangan pengelola.'"
        :back-url="route('lomba.index')"
        back-label="Kembali ke Data Lomba"
    />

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
        action="{{ $isEdit ? route('lomba.update', ['lomba' => $item['id_lomba']]) : route('lomba.store') }}"
    >
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <div class="ek-card">
            <div class="ek-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="ek-form-section-title">
                    <i class="bi bi-flag me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                    Informasi Lomba
                </h2>

                @if ($isEdit)
                    <x-badge
                        :variant="($item['id_ekskul'] ?? null) === null ? 'accent' : 'info'"
                        :icon="($item['id_ekskul'] ?? null) === null ? 'bi-globe2' : 'bi-stars'"
                        :label="$item['nama_ekskul'] ?? 'Lomba Umum'"
                    />
                @endif
            </div>

            <div class="p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-12 col-lg-6">
                        <label for="id_ekskul" class="form-label small fw-semibold ek-heading mb-1">
                            Ekstrakurikuler
                            @if ($isPembina)
                                <span class="text-danger">*</span>
                            @endif
                        </label>
                        <select
                            id="id_ekskul"
                            name="id_ekskul"
                            class="form-select @error('id_ekskul') is-invalid @enderror"
                            @if ($isPembina) required @endif
                        >
                            @if ($isAdmin)
                                <option value="" @selected($selectedEkskul === '')>
                                    Lomba Umum (Semua Ekstrakurikuler)
                                </option>
                            @else
                                <option value="" @selected($selectedEkskul === '')>
                                    Pilih ekstrakurikuler binaan
                                </option>
                            @endif

                            @foreach ($ekskulOptions as $opt)
                                <option
                                    value="{{ $opt['value'] ?? '' }}"
                                    @selected($selectedEkskul === (string) ($opt['value'] ?? ''))
                                >
                                    {{ $opt['label'] ?? '—' }}
                                </option>
                            @endforeach
                        </select>
                        <x-field-error field="id_ekskul" />
                        <div class="form-text">
                            @if ($isAdmin)
                                Pilih <strong>Lomba Umum</strong> bila tidak terikat satu ekstrakurikuler, atau pilih ekstrakurikuler tertentu.
                            @elseif ($ekskulOptions === [])
                                Belum ada ekstrakurikuler binaan yang tersedia untuk akun Anda.
                            @else
                                Pembina hanya dapat mengelola lomba untuk ekstrakurikuler binaannya.
                            @endif
                        </div>
                    </div>

                    <div class="col-12 col-lg-6">
                        <label for="nama_lomba" class="form-label small fw-semibold ek-heading mb-1">
                            Nama Lomba <span class="text-danger">*</span>
                        </label>
                        <input
                            id="nama_lomba"
                            type="text"
                            name="nama_lomba"
                            maxlength="150"
                            value="{{ $namaLombaValue }}"
                            class="form-control @error('nama_lomba') is-invalid @enderror"
                            placeholder="Contoh: Lomba Tingkat Pramuka Penggalang"
                            required
                        >
                        <x-field-error field="nama_lomba" />
                        <div class="form-text">Maksimal 150 karakter.</div>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="tanggal" class="form-label small fw-semibold ek-heading mb-1">
                            Tanggal Lomba <span class="text-danger">*</span>
                        </label>
                        <input
                            id="tanggal"
                            type="date"
                            name="tanggal"
                            value="{{ $tanggalValue }}"
                            class="form-control @error('tanggal') is-invalid @enderror"
                            required
                        >
                        <x-field-error field="tanggal" />
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="tingkat" class="form-label small fw-semibold ek-heading mb-1">
                            Tingkat Lomba <span class="text-danger">*</span>
                        </label>
                        <input
                            id="tingkat"
                            type="text"
                            name="tingkat"
                            maxlength="30"
                            list="ekTingkatLombaList"
                            value="{{ $tingkatValue }}"
                            class="form-control @error('tingkat') is-invalid @enderror"
                            placeholder="Contoh: Sekolah, Kota, Provinsi, Nasional"
                            required
                        >
                        <datalist id="ekTingkatLombaList">
                            <option value="Sekolah">
                            <option value="Kecamatan">
                            <option value="Kota">
                            <option value="Provinsi">
                            <option value="Nasional">
                        </datalist>
                        <x-field-error field="tingkat" />
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="lokasi" class="form-label small fw-semibold ek-heading mb-1">
                            Lokasi <span class="fw-normal text-muted">(opsional)</span>
                        </label>
                        <input
                            id="lokasi"
                            type="text"
                            name="lokasi"
                            maxlength="150"
                            value="{{ $lokasiValue }}"
                            class="form-control @error('lokasi') is-invalid @enderror"
                            placeholder="Contoh: GOR Pajajaran Bandung"
                        >
                        <x-field-error field="lokasi" />
                    </div>

                    <div class="col-12">
                        <label for="deskripsi" class="form-label small fw-semibold ek-heading mb-1">
                            Deskripsi <span class="fw-normal text-muted">(opsional)</span>
                        </label>
                        <textarea
                            id="deskripsi"
                            name="deskripsi"
                            rows="4"
                            class="form-control @error('deskripsi') is-invalid @enderror"
                            placeholder="Tuliskan keterangan lomba, kategori peserta, atau informasi tambahan..."
                        >{{ $deskripsiValue }}</textarea>
                        <x-field-error field="deskripsi" />
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column-reverse flex-sm-row justify-content-sm-end gap-2 mt-3">
            <a href="{{ route('lomba.index') }}" class="btn btn-outline-secondary px-3">
                Batal
            </a>
            <button type="submit" class="btn btn-primary px-3 d-inline-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-check-lg" aria-hidden="true"></i>
                <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Lomba' }}</span>
            </button>
        </div>
    </form>
@endsection
