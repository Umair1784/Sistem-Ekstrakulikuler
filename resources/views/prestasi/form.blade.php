@extends('layouts.app')

@php
    $isEdit = !empty($item?->id_prestasi);
    $pageTitle = $isEdit ? 'Edit Prestasi' : 'Tambah Prestasi';

    $selectedSiswa = (string) old('id_siswa', $item?->id_siswa ?? '');
    $selectedLomba = (string) old('id_lomba', $item?->id_lomba ?? '');
    $juaraValue = (string) old('juara', $item?->juara ?? '');
    $keteranganValue = (string) old('keterangan', $item?->keterangan ?? '');
@endphp

@section('title', $pageTitle . ' — EkskulKu')

@section('content')
    <x-page-header
        :title="$pageTitle"
        :subtitle="$isEdit
            ? 'Perbarui data siswa, perlombaan, peringkat juara, atau dokumen sertifikat prestasi.'
            : 'Lengkapi informasi pencapaian siswa dalam perlombaan untuk dicatat ke sistem.'"
        :back-url="route('prestasi.index')"
        back-label="Kembali ke Data Prestasi"
    />

    <form
        method="POST"
        action="{{ $isEdit ? route('prestasi.update', $item->id_prestasi) : route('prestasi.store') }}"
        enctype="multipart/form-data"
    >
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <div class="ek-card">
            <div class="ek-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <h2 class="ek-form-section-title">
                    <i class="bi bi-trophy me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                    Detail Prestasi
                </h2>

                @if ($isEdit)
                    <x-badge
                        variant="accent"
                        icon="bi-award"
                        :label="$item->juara ?? 'Prestasi'"
                    />
                @endif
            </div>

            <div class="p-3 p-md-4">
                <div class="row g-3">
                    <div class="col-12 col-lg-6">
                        <label for="id_siswa" class="form-label small fw-semibold ek-heading mb-1">
                            Siswa <span class="text-danger">*</span>
                        </label>
                        <select
                            id="id_siswa"
                            name="id_siswa"
                            class="form-select @error('id_siswa') is-invalid @enderror"
                            required
                        >
                            <option value="">Pilih siswa</option>
                            @foreach ($siswa as $dataSiswa)
                                <option
                                    value="{{ $dataSiswa->id_siswa }}"
                                    @selected($selectedSiswa === (string) $dataSiswa->id_siswa)
                                >
                                    {{ $dataSiswa->nama }}
                                </option>
                            @endforeach
                        </select>
                        <x-field-error field="id_siswa" />
                        <div class="form-text">Pilih siswa yang meraih pencapaian pada perlombaan.</div>
                    </div>

                    <div class="col-12 col-lg-6">
                        <label for="id_lomba" class="form-label small fw-semibold ek-heading mb-1">
                            Lomba <span class="text-danger">*</span>
                        </label>
                        <select
                            id="id_lomba"
                            name="id_lomba"
                            class="form-select @error('id_lomba') is-invalid @enderror"
                            required
                        >
                            <option value="">Pilih lomba</option>
                            @foreach ($lomba as $dataLomba)
                                <option
                                    value="{{ $dataLomba->id_lomba }}"
                                    @selected($selectedLomba === (string) $dataLomba->id_lomba)
                                >
                                    {{ $dataLomba->nama_lomba }}
                                </option>
                            @endforeach
                        </select>
                        <x-field-error field="id_lomba" />
                        <div class="form-text">Pilih ajang perlombaan yang diikuti siswa.</div>
                    </div>

                    <div class="col-12 col-lg-6">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label for="juara" class="form-label small fw-semibold ek-heading mb-0">
                                Pencapaian / Juara <span class="text-danger">*</span>
                            </label>
                            <span id="ekJuaraCounter" class="small" style="color: var(--ek-text-muted); font-size: 0.75rem;">
                                {{ mb_strlen($juaraValue) }}/50
                            </span>
                        </div>
                        <input
                            id="juara"
                            type="text"
                            name="juara"
                            maxlength="50"
                            value="{{ $juaraValue }}"
                            class="form-control @error('juara') is-invalid @enderror"
                            placeholder="Contoh: Juara 1, Juara Harapan 2, Medali Emas"
                            required
                        >
                        <x-field-error field="juara" />
                        <div class="form-text">Ringkas dan jelas, maksimal 50 karakter.</div>
                    </div>

                    <div class="col-12 col-lg-6">
                        <label for="sertifikat" class="form-label small fw-semibold ek-heading mb-1">
                            Sertifikat
                        </label>
                        <input
                            id="sertifikat"
                            type="file"
                            name="sertifikat"
                            class="form-control @error('sertifikat') is-invalid @enderror"
                            accept=".pdf,.jpg,.jpeg,.png"
                        >
                        <x-field-error field="sertifikat" />
                        <div class="form-text">
                            Format PDF, JPG, JPEG, atau PNG. Maksimal 5 MB.
                        </div>
                    </div>

                    @if ($isEdit && !empty($item?->sertifikat))
                        <div class="col-12">
                            <div class="ek-highlight-soft rounded p-3 small d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-file-earmark-check" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                                    <span>
                                        Sertifikat saat ini sudah terunggah. Unggah berkas baru jika ingin menggantinya.
                                    </span>
                                </div>
                                <a
                                    href="{{ route('prestasi.sertifikat', $item->id_prestasi) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1"
                                >
                                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                    <span>Lihat Sertifikat Saat Ini</span>
                                </a>
                            </div>
                        </div>
                    @endif

                    <div class="col-12">
                        <label for="keterangan" class="form-label small fw-semibold ek-heading mb-1">
                            Keterangan
                        </label>
                        <textarea
                            id="keterangan"
                            name="keterangan"
                            rows="4"
                            class="form-control @error('keterangan') is-invalid @enderror"
                            placeholder="Tuliskan catatan tambahan mengenai kategori lomba, tingkat kompetisi, atau pembimbing..."
                        >{{ $keteranganValue }}</textarea>
                        <x-field-error field="keterangan" />
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column-reverse flex-sm-row justify-content-sm-end gap-2 mt-3">
            <a href="{{ route('prestasi.index') }}" class="btn btn-outline-secondary px-3">
                Batal
            </a>
            <button type="submit" class="btn btn-primary px-3 d-inline-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-check-lg" aria-hidden="true"></i>
                <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Prestasi' }}</span>
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const juaraInput = document.getElementById('juara');
    const counter = document.getElementById('ekJuaraCounter');

    if (!juaraInput || !counter) {
        return;
    }

    const updateCounter = () => {
        counter.textContent = `${juaraInput.value.length}/50`;
    };

    juaraInput.addEventListener('input', updateCounter);
});
</script>
@endpush