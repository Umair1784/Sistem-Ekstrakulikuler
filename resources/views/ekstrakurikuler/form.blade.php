@extends('layouts.app')

@php
    $item = $item ?? [];
    $options = $options ?? [];
    $pembinaOptions = $options['id_pembina'] ?? [];
    $isEdit = isset($item['id_ekskul']);
    $pageTitle = $isEdit ? 'Edit Ekstrakurikuler' : 'Tambah Ekstrakurikuler';
@endphp

@section('title', $pageTitle . ' — EkskulKu')

@section('content')
    <x-page-header
        :title="$pageTitle"
        :subtitle="$isEdit ? 'Perbarui informasi program ekstrakurikuler.' : 'Lengkapi informasi untuk menambahkan program ekstrakurikuler.'"
        :back-url="route('ekstrakurikuler.index')"
        back-label="Kembali ke Katalog"
    />

    <form
        method="POST"
        action="{{ $isEdit ? route('ekstrakurikuler.update', ['ekskul' => $item['id_ekskul']]) : route('ekstrakurikuler.store') }}"
    >
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <div class="ek-card">
            <div class="ek-card-header">
                <h2 class="ek-form-section-title">
                    <i class="bi bi-stars me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                    Informasi Ekstrakurikuler
                </h2>
            </div>

            <div class="p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="id_pembina" class="form-label small fw-semibold ek-heading mb-1">
                            Pembina <span class="text-danger">*</span>
                        </label>
                        <select
                            id="id_pembina"
                            name="id_pembina"
                            class="form-select @error('id_pembina') is-invalid @enderror"
                            required
                        >
                            <option value="">Pilih pembina</option>
                            @foreach ($pembinaOptions as $option)
                                <option
                                    value="{{ $option['value'] }}"
                                    @selected((string) old('id_pembina', $item['id_pembina'] ?? '') === (string) $option['value'])
                                >
                                    {{ $option['label'] }}
                                </option>
                            @endforeach
                        </select>
                        <x-field-error field="id_pembina" />
                        @if ($pembinaOptions === [])
                            <div class="form-text">Pilihan pembina belum tersedia.</div>
                        @endif
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="nama_ekskul" class="form-label small fw-semibold ek-heading mb-1">
                            Nama Ekstrakurikuler <span class="text-danger">*</span>
                        </label>
                        <input
                            id="nama_ekskul"
                            type="text"
                            name="nama_ekskul"
                            maxlength="100"
                            value="{{ old('nama_ekskul', $item['nama_ekskul'] ?? '') }}"
                            class="form-control @error('nama_ekskul') is-invalid @enderror"
                            placeholder="Masukkan nama ekstrakurikuler"
                            required
                        >
                        <x-field-error field="nama_ekskul" />
                    </div>

                    <div class="col-12">
                        <label for="deskripsi" class="form-label small fw-semibold ek-heading mb-1">Deskripsi</label>
                        <textarea
                            id="deskripsi"
                            name="deskripsi"
                            rows="4"
                            class="form-control @error('deskripsi') is-invalid @enderror"
                            placeholder="Jelaskan kegiatan ekstrakurikuler"
                        >{{ old('deskripsi', $item['deskripsi'] ?? '') }}</textarea>
                        <x-field-error field="deskripsi" />
                    </div>

                    <div class="col-12 col-lg-6">
                        <label for="visi" class="form-label small fw-semibold ek-heading mb-1">Visi</label>
                        <textarea
                            id="visi"
                            name="visi"
                            rows="4"
                            class="form-control @error('visi') is-invalid @enderror"
                            placeholder="Tuliskan visi ekstrakurikuler"
                        >{{ old('visi', $item['visi'] ?? '') }}</textarea>
                        <x-field-error field="visi" />
                    </div>

                    <div class="col-12 col-lg-6">
                        <label for="misi" class="form-label small fw-semibold ek-heading mb-1">Misi</label>
                        <textarea
                            id="misi"
                            name="misi"
                            rows="4"
                            class="form-control @error('misi') is-invalid @enderror"
                            placeholder="Tuliskan misi ekstrakurikuler"
                        >{{ old('misi', $item['misi'] ?? '') }}</textarea>
                        <x-field-error field="misi" />
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column-reverse flex-sm-row justify-content-sm-end gap-2 mt-3">
            <a href="{{ route('ekstrakurikuler.index') }}" class="btn btn-outline-secondary px-3">
                Batal
            </a>
            <button type="submit" class="btn btn-primary px-3 d-inline-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-check-lg" aria-hidden="true"></i>
                <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Ekstrakurikuler' }}</span>
            </button>
        </div>
    </form>
@endsection
