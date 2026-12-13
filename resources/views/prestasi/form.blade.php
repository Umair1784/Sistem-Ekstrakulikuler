@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="mb-4">
        <h3>{{ $item ? 'Edit Prestasi' : 'Tambah Prestasi' }}</h3>
        <p class="text-muted mb-0">Lengkapi informasi pencapaian siswa.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form
                action="{{ $item ? route('prestasi.update', $item->id_prestasi) : route('prestasi.store') }}"
                method="POST"
                enctype="multipart/form-data"
            >
                @csrf

                @if($item)
                    @method('PATCH')
                @endif

                <div class="mb-3">
                    <label for="id_siswa" class="form-label">Siswa</label>
                    <select name="id_siswa" id="id_siswa" class="form-select" required>
                        <option value="">Pilih siswa</option>

                        @foreach($siswa as $dataSiswa)
                            <option
                                value="{{ $dataSiswa->id_siswa }}"
                                @selected(old('id_siswa', $item?->id_siswa) == $dataSiswa->id_siswa)
                            >
                                {{ $dataSiswa->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="id_lomba" class="form-label">Lomba</label>
                    <select name="id_lomba" id="id_lomba" class="form-select" required>
                        <option value="">Pilih lomba</option>

                        @foreach($lomba as $dataLomba)
                            <option
                                value="{{ $dataLomba->id_lomba }}"
                                @selected(old('id_lomba', $item?->id_lomba) == $dataLomba->id_lomba)
                            >
                                {{ $dataLomba->nama_lomba }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="juara" class="form-label">Pencapaian / Juara</label>
                    <input
                        type="text"
                        name="juara"
                        id="juara"
                        class="form-control"
                        value="{{ old('juara', $item?->juara) }}"
                        maxlength="50"
                        placeholder="Contoh: Juara 1"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="sertifikat" class="form-label">Sertifikat</label>
                    <input
                        type="file"
                        name="sertifikat"
                        id="sertifikat"
                        class="form-control"
                        accept=".pdf,.jpg,.jpeg,.png"
                    >
                    <small class="text-muted">
                        Format PDF, JPG, JPEG, atau PNG. Maksimal 5 MB.
                    </small>

                    @if($item?->sertifikat)
                        <div class="mt-2">
                            Sertifikat saat ini:
                            <a
                                href="{{ route('prestasi.sertifikat', $prestasi->id_prestasi) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                Lihat sertifikat
                            </a>
                        </div>
                    @endif
                </div>

                <div class="mb-3">
                    <label for="keterangan" class="form-label">Keterangan</label>
                    <textarea
                        name="keterangan"
                        id="keterangan"
                        class="form-control"
                        rows="4"
                    >{{ old('keterangan', $item?->keterangan) }}</textarea>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        Simpan
                    </button>

                    <a href="{{ route('prestasi.index') }}" class="btn btn-secondary">
                        Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
