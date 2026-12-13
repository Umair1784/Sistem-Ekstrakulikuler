@extends('layouts.app')

@section('title', $item->exists ? 'Edit Ekstrakurikuler' : 'Tambah Ekstrakurikuler')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h4 class="mb-1">
            {{ $item->exists ? 'Edit Ekstrakurikuler' : 'Tambah Ekstrakurikuler' }}
        </h4>
        <p class="text-muted mb-0">
            Lengkapi informasi ekstrakurikuler di bawah ini.
        </p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <form
                action="{{ $item->exists
                    ? route('ekstrakurikuler.update', $item->getKey())
                    : route('ekstrakurikuler.store') }}"
                method="POST"
            >
                @csrf

                @if ($item->exists)
                    @method('PATCH')
                @endif

                <div class="mb-3">
                    <label for="nama_ekskul" class="form-label">
                        Nama Ekstrakurikuler
                    </label>

                    <input
                        type="text"
                        name="nama_ekskul"
                        id="nama_ekskul"
                        class="form-control @error('nama_ekskul') is-invalid @enderror"
                        value="{{ old('nama_ekskul', $item->nama_ekskul) }}"
                        maxlength="100"
                        required
                    >

                    @error('nama_ekskul')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="id_pembina" class="form-label">
                        Pembina
                    </label>

                    <select
                        name="id_pembina"
                        id="id_pembina"
                        class="form-select @error('id_pembina') is-invalid @enderror"
                        required
                    >
                        <option value="">Pilih Pembina</option>

                        @foreach ($pembinaOptions as $pembina)
                            <option
                                value="{{ $pembina->id_pembina }}"
                                @selected(
                                    old('id_pembina', $item->id_pembina)
                                    == $pembina->id_pembina
                                )
                            >
                                {{ $pembina->nama_pembina }}
                            </option>
                        @endforeach
                    </select>

                    @error('id_pembina')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label">
                        Deskripsi
                    </label>

                    <textarea
                        name="deskripsi"
                        id="deskripsi"
                        rows="3"
                        class="form-control @error('deskripsi') is-invalid @enderror"
                    >{{ old('deskripsi', $item->deskripsi) }}</textarea>

                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="visi" class="form-label">
                        Visi
                    </label>

                    <textarea
                        name="visi"
                        id="visi"
                        rows="3"
                        class="form-control @error('visi') is-invalid @enderror"
                    >{{ old('visi', $item->visi) }}</textarea>

                    @error('visi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="misi" class="form-label">
                        Misi
                    </label>

                    <textarea
                        name="misi"
                        id="misi"
                        rows="3"
                        class="form-control @error('misi') is-invalid @enderror"
                    >{{ old('misi', $item->misi) }}</textarea>

                    @error('misi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        {{ $item->exists ? 'Simpan Perubahan' : 'Simpan Data' }}
                    </button>

                    <a href="{{ route('ekstrakurikuler.index') }}"
                       class="btn btn-outline-secondary">
                        Batal
                    </a>
                </div>

            </form>

        </div>
    </div>

</div>
@endsection
