@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="mb-4">
        <h3>{{ $item ? 'Edit Lomba' : 'Tambah Lomba' }}</h3>
        <p class="text-muted mb-0">Lengkapi informasi perlombaan.</p>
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
                action="{{ $item ? route('lomba.update', $item->id_lomba) : route('lomba.store') }}"
                method="POST"
            >
                @csrf

                @if($item)
                    @method('PATCH')
                @endif

                <div class="mb-3">
                    <label for="nama_lomba" class="form-label">Nama Lomba</label>
                    <input
                        type="text"
                        name="nama_lomba"
                        id="nama_lomba"
                        class="form-control"
                        value="{{ old('nama_lomba', $item?->nama_lomba) }}"
                        maxlength="150"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="id_ekskul" class="form-label">Ekstrakurikuler</label>
                    <select name="id_ekskul" id="id_ekskul" class="form-select">
                        <option value="">Lomba umum</option>

                        @foreach($ekstrakurikuler as $ekskul)
                            <option
                                value="{{ $ekskul->id_ekskul }}"
                                @selected(old('id_ekskul', $item?->id_ekskul) == $ekskul->id_ekskul)
                            >
                                {{ $ekskul->nama_ekskul }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="tanggal" class="form-label">Tanggal Lomba</label>
                    <input
                        type="date"
                        name="tanggal"
                        id="tanggal"
                        class="form-control"
                        value="{{ old('tanggal', $item?->tanggal?->format('Y-m-d')) }}"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="tingkat" class="form-label">Tingkat Lomba</label>
                    <input
                        type="text"
                        name="tingkat"
                        id="tingkat"
                        class="form-control"
                        value="{{ old('tingkat', $item?->tingkat) }}"
                        maxlength="30"
                        placeholder="Contoh: Sekolah, Kota, Provinsi, Nasional"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="lokasi" class="form-label">Lokasi</label>
                    <input
                        type="text"
                        name="lokasi"
                        id="lokasi"
                        class="form-control"
                        value="{{ old('lokasi', $item?->lokasi) }}"
                        maxlength="150"
                    >
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label">Deskripsi</label>
                    <textarea
                        name="deskripsi"
                        id="deskripsi"
                        class="form-control"
                        rows="4"
                    >{{ old('deskripsi', $item?->deskripsi) }}</textarea>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        Simpan
                    </button>

                    <a href="{{ route('lomba.index') }}" class="btn btn-secondary">
                        Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
