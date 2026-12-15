@extends('layouts.app')

@php
    $item = $item ?? [];
    $options = $options ?? [];
    $ekskulOptions = $options['id_ekskul'] ?? [];
    $isEdit = !empty($item['id_pengumuman']);
    $role = $viewer['role'] ?? null;
    $isAdmin = $role === 'admin';
    $isPembina = $role === 'pembina';
    $pageTitle = $isEdit ? 'Edit Pengumuman' : 'Tambah Pengumuman';
    $selectedEkskul = (string) old('id_ekskul', $item['id_ekskul'] ?? '');
    $judulValue = (string) old('judul', $item['judul'] ?? '');
    $isiValue = (string) old('isi', $item['isi'] ?? '');
@endphp

@section('title', $pageTitle . ' — EkskulKu')

@section('content')
    <x-page-header
        :title="$pageTitle"
        :subtitle="$isEdit
            ? 'Perbarui sasaran, judul, atau isi pengumuman yang sudah diterbitkan.'
            : 'Susun pengumuman baru untuk menyampaikan informasi kegiatan kepada warga sekolah.'"
        :back-url="route('pengumuman.index')"
        back-label="Kembali ke Pengumuman"
    />

    <form
        method="POST"
        action="{{ $isEdit ? route('pengumuman.update', ['pengumuman' => $item['id_pengumuman']]) : route('pengumuman.store') }}"
    >
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <div class="ek-card">
            <div class="ek-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="ek-form-section-title">
                    <i class="bi bi-megaphone me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                    Detail Pengumuman
                </h2>

                @if ($isEdit)
                    <x-badge
                        :variant="($item['id_ekskul'] ?? null) === null ? 'accent' : 'info'"
                        :icon="($item['id_ekskul'] ?? null) === null ? 'bi-broadcast' : 'bi-stars'"
                        :label="$item['nama_ekskul'] ?? 'Umum'"
                    />
                @endif
            </div>

            <div class="p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-12 col-lg-6">
                        <label for="id_ekskul" class="form-label small fw-semibold ek-heading mb-1">
                            Sasaran Ekstrakurikuler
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
                                <option value="" @selected($selectedEkskul === '')>Umum (Semua Pengguna)</option>
                            @else
                                <option value="" @selected($selectedEkskul === '')>Pilih ekstrakurikuler binaan</option>
                            @endif

                            @foreach ($ekskulOptions as $opt)
                                <option
                                    value="{{ $opt['value'] }}"
                                    @selected($selectedEkskul === (string) $opt['value'])
                                >
                                    {{ $opt['label'] }}
                                </option>
                            @endforeach
                        </select>
                        <x-field-error field="id_ekskul" />
                        <div class="form-text">
                            @if ($isAdmin)
                                Pilih <strong>Umum</strong> untuk menjangkau seluruh pengguna, atau pilih ekstrakurikuler tertentu.
                            @elseif ($ekskulOptions === [])
                                Belum ada ekstrakurikuler binaan yang tersedia untuk akun Anda.
                            @else
                                Pembina hanya dapat menerbitkan pengumuman untuk ekstrakurikuler binaannya.
                            @endif
                        </div>
                    </div>

                    <div class="col-12 col-lg-6">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label for="judul" class="form-label small fw-semibold ek-heading mb-0">
                                Judul Pengumuman <span class="text-danger">*</span>
                            </label>
                            <span id="ekJudulCounter" class="small" style="color: var(--ek-text-muted); font-size: 0.75rem;">
                                {{ mb_strlen($judulValue) }}/150
                            </span>
                        </div>
                        <input
                            id="judul"
                            type="text"
                            name="judul"
                            maxlength="150"
                            value="{{ $judulValue }}"
                            class="form-control @error('judul') is-invalid @enderror"
                            placeholder="Contoh: Jadwal Latihan Gabungan Pekan Ini"
                            required
                        >
                        <x-field-error field="judul" />
                        <div class="form-text">Ringkas dan jelas, maksimal 150 karakter.</div>
                    </div>

                    <div class="col-12">
                        <label for="isi" class="form-label small fw-semibold ek-heading mb-1">
                            Isi Pengumuman <span class="text-danger">*</span>
                        </label>
                        <textarea
                            id="isi"
                            name="isi"
                            rows="6"
                            class="form-control @error('isi') is-invalid @enderror"
                            placeholder="Tuliskan rincian informasi, waktu, tempat, atau perlengkapan yang perlu diperhatikan..."
                            required
                        >{{ $isiValue }}</textarea>
                        <x-field-error field="isi" />
                    </div>

                    @if ($isEdit && (!empty($item['nama_pembuat']) || !empty($item['tanggal_dibuat'])))
                        <div class="col-12">
                            <div class="ek-highlight-soft rounded p-3 small d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex flex-wrap align-items-center gap-3">
                                    @if (!empty($item['nama_pembuat']))
                                        <span>
                                            <i class="bi bi-person-circle me-1" aria-hidden="true"></i>
                                            Pembuat asli: <strong class="ek-heading">{{ $item['nama_pembuat'] }}</strong>
                                        </span>
                                    @endif
                                    @if (!empty($item['tanggal_dibuat']))
                                        <span>
                                            <i class="bi bi-clock me-1" aria-hidden="true"></i>
                                            Dibuat pada: <strong class="ek-heading">{{ $item['tanggal_dibuat'] }}</strong>
                                        </span>
                                    @endif
                                </div>
                                <span style="color: var(--ek-text-muted);">
                                    Identitas pembuat dan waktu awal tetap dipertahankan.
                                </span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="d-flex flex-column-reverse flex-sm-row justify-content-sm-end gap-2 mt-3">
            <a href="{{ route('pengumuman.index') }}" class="btn btn-outline-secondary px-3">
                Batal
            </a>
            <button type="submit" class="btn btn-primary px-3 d-inline-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-check-lg" aria-hidden="true"></i>
                <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pengumuman' }}</span>
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const judulInput = document.getElementById('judul');
    const counter = document.getElementById('ekJudulCounter');

    if (!judulInput || !counter) {
        return;
    }

    const updateCounter = () => {
        counter.textContent = `${judulInput.value.length}/150`;
    };

    judulInput.addEventListener('input', updateCounter);
});
</script>
@endpush
