@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="mb-4">
        <h3>{{ $isEdit ? 'Edit Jadwal' : 'Tambah Jadwal' }}</h3>
        <p class="text-muted mb-0">
            {{ $isEdit ? 'Perbarui informasi jadwal ekstrakurikuler.' : 'Masukkan informasi jadwal ekstrakurikuler baru.' }}
        </p>
    </div>

    <form
        action="{{ $isEdit ? route('jadwal.update', $item->id_jadwal) : route('jadwal.store') }}"
        method="POST"
    >
        @csrf

        @if($isEdit)
            @method('PATCH')
        @endif

        <div class="card">
            <div class="card-body">
                <div class="mb-3">
                    <label for="id_ekskul" class="form-label">
                        Ekstrakurikuler
                    </label>

                    <select
                        name="id_ekskul"
                        id="id_ekskul"
                        class="form-select @error('id_ekskul') is-invalid @enderror"
                        required
                    >
                        <option value="">Pilih ekstrakurikuler</option>

                        @foreach($ekstrakurikuler as $ekskul)
                            <option
                                value="{{ $ekskul->id_ekskul }}"
                                @selected(old('id_ekskul', $item->id_ekskul) == $ekskul->id_ekskul)
                            >
                                {{ $ekskul->nama_ekskul }}
                            </option>
                        @endforeach
                    </select>

                    @error('id_ekskul')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="hari" class="form-label">Hari</label>

                    <select
                        name="hari"
                        id="hari"
                        class="form-select @error('hari') is-invalid @enderror"
                        required
                    >
                        <option value="">Pilih hari</option>

                        @foreach(config('ekskulku.hari', []) as $hari)
                            <option
                                value="{{ $hari }}"
                                @selected(old('hari', $item->hari) === $hari)
                            >
                                {{ $hari }}
                            </option>
                        @endforeach
                    </select>

                    @error('hari')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="jam_mulai" class="form-label">
                            Jam Mulai
                        </label>

                        <input
                            type="time"
                            name="jam_mulai"
                            id="jam_mulai"
                            class="form-control @error('jam_mulai') is-invalid @enderror"
                            value="{{ old('jam_mulai', $item->jam_mulai ? substr((string) $item->jam_mulai, 0, 5) : '') }}"
                            required
                        >

                        @error('jam_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="jam_selesai" class="form-label">
                            Jam Selesai
                        </label>

                        <input
                            type="time"
                            name="jam_selesai"
                            id="jam_selesai"
                            class="form-control @error('jam_selesai') is-invalid @enderror"
                            value="{{ old('jam_selesai', $item->jam_selesai ? substr((string) $item->jam_selesai, 0, 5) : '') }}"
                            required
                        >

                        @error('jam_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="lokasi" class="form-label">Lokasi</label>

                    <input
                        type="text"
                        name="lokasi"
                        id="lokasi"
                        class="form-control @error('lokasi') is-invalid @enderror"
                        value="{{ old('lokasi', $item->lokasi) }}"
                        placeholder="Masukkan lokasi kegiatan"
                        required
                    >

                    @error('lokasi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('jadwal.index') }}" class="btn btn-secondary">
                    Kembali
                </a>

                <button type="submit" class="btn btn-primary">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Jadwal' }}
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
