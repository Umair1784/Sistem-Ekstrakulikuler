@extends('layouts.app')

@section('title', ($item['id_pengumuman'] ? 'Edit Pengumuman' : 'Tambah Pengumuman') . ' — EkskulKu')

@section('content')
    @php($isEdit = $item['id_pengumuman'] !== null)

    <h1>{{ $isEdit ? 'Edit Pengumuman' : 'Tambah Pengumuman' }} (Stub)</h1>
    <p><a href="{{ route('pengumuman.index') }}">Kembali ke Daftar Pengumuman</a></p>

    <form method="POST" action="{{ $isEdit ? route('pengumuman.update', ['pengumuman' => $item['id_pengumuman']]) : route('pengumuman.store') }}">
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <div>
            <label for="id_ekskul">Ekstrakurikuler</label>
            <select id="id_ekskul" name="id_ekskul">
                @if (($viewer['role'] ?? null) === 'admin')
                    <option value="">Umum (Semua Pengguna)</option>
                @else
                    <option value="">-- Pilih Ekstrakurikuler Binaan --</option>
                @endif
                @foreach ($options['id_ekskul'] as $opt)
                    <option value="{{ $opt['value'] }}" @selected((string) old('id_ekskul', $item['id_ekskul'] ?? '') === $opt['value'])>
                        {{ $opt['label'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="judul">Judul</label>
            <input id="judul" type="text" name="judul" maxlength="150" value="{{ old('judul', $item['judul']) }}" required>
        </div>

        <div>
            <label for="isi">Isi Pengumuman</label>
            <textarea id="isi" name="isi" required>{{ old('isi', $item['isi']) }}</textarea>
        </div>

        <button type="submit">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pengumuman' }}</button>
    </form>
@endsection
