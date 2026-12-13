@extends('layouts.app')

@php
    $item = $item ?? [];
    $options = $options ?? [];
    $ekskulOptions = $options['id_ekskul'] ?? [];
    $isEdit = isset($item['id_jadwal']);
    $pageTitle = $isEdit ? 'Edit Jadwal' : 'Tambah Jadwal';
    $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
@endphp

@section('title', $pageTitle . ' — EkskulKu')

@section('content')
    <x-page-header
        :title="$pageTitle"
        :subtitle="$isEdit ? 'Perbarui jadwal kegiatan ekstrakurikuler.' : 'Lengkapi informasi jadwal kegiatan ekstrakurikuler.'"
        :back-url="route('jadwal.index')"
        back-label="Kembali ke Jadwal"
    />

    <form
        method="POST"
        action="{{ $isEdit ? route('jadwal.update', ['jadwal' => $item['id_jadwal']]) : route('jadwal.store') }}"
    >
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <div class="ek-card">
            <div class="ek-card-header">
                <h2 class="ek-form-section-title">
                    <i class="bi bi-calendar-week me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                    Informasi Jadwal
                </h2>
            </div>

            <div class="p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="id_ekskul" class="form-label small fw-semibold ek-heading mb-1">
                            Ekstrakurikuler <span class="text-danger">*</span>
                        </label>
                        <select
                            id="id_ekskul"
                            name="id_ekskul"
                            class="form-select @error('id_ekskul') is-invalid @enderror"
                            required
                        >
                            <option value="">Pilih ekstrakurikuler</option>
                            @foreach ($ekskulOptions as $option)
                                <option
                                    value="{{ $option['value'] }}"
                                    @selected((string) old('id_ekskul', $item['id_ekskul'] ?? '') === (string) $option['value'])
                                >
                                    {{ $option['label'] }}
                                </option>
                            @endforeach
                        </select>
                        <x-field-error field="id_ekskul" />
                        @if ($ekskulOptions === [])
                            <div class="form-text">Pilihan ekstrakurikuler belum tersedia.</div>
                        @endif
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="hari" class="form-label small fw-semibold ek-heading mb-1">
                            Hari <span class="text-danger">*</span>
                        </label>
                        <select
                            id="hari"
                            name="hari"
                            class="form-select @error('hari') is-invalid @enderror"
                            required
                        >
                            <option value="">Pilih hari</option>
                            @foreach ($days as $day)
                                <option
                                    value="{{ $day }}"
                                    @selected(old('hari', $item['hari'] ?? '') === $day)
                                >
                                    {{ $day }}
                                </option>
                            @endforeach
                        </select>
                        <x-field-error field="hari" />
                    </div>

                    <div class="col-12 col-sm-6">
                        <label for="jam_mulai" class="form-label small fw-semibold ek-heading mb-1">
                            Jam Mulai <span class="text-danger">*</span>
                        </label>
                        <input
                            id="jam_mulai"
                            type="time"
                            name="jam_mulai"
                            value="{{ old('jam_mulai', $item['jam_mulai'] ?? '') }}"
                            class="form-control @error('jam_mulai') is-invalid @enderror"
                            required
                        >
                        <x-field-error field="jam_mulai" />
                    </div>

                    <div class="col-12 col-sm-6">
                        <label for="jam_selesai" class="form-label small fw-semibold ek-heading mb-1">
                            Jam Selesai <span class="text-danger">*</span>
                        </label>
                        <input
                            id="jam_selesai"
                            type="time"
                            name="jam_selesai"
                            value="{{ old('jam_selesai', $item['jam_selesai'] ?? '') }}"
                            class="form-control @error('jam_selesai') is-invalid @enderror"
                            required
                        >
                        <x-field-error field="jam_selesai" />
                    </div>

                    <div class="col-12">
                        <label for="lokasi" class="form-label small fw-semibold ek-heading mb-1">
                            Lokasi <span class="text-danger">*</span>
                        </label>
                        <input
                            id="lokasi"
                            type="text"
                            name="lokasi"
                            value="{{ old('lokasi', $item['lokasi'] ?? '') }}"
                            class="form-control @error('lokasi') is-invalid @enderror"
                            placeholder="Masukkan lokasi kegiatan"
                            required
                        >
                        <x-field-error field="lokasi" />
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column-reverse flex-sm-row justify-content-sm-end gap-2 mt-3">
            <a href="{{ route('jadwal.index') }}" class="btn btn-outline-secondary px-3">
                Batal
            </a>
            <button type="submit" class="btn btn-primary px-3 d-inline-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-check-lg" aria-hidden="true"></i>
                <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Jadwal' }}</span>
            </button>
        </div>
    </form>
@endsection
