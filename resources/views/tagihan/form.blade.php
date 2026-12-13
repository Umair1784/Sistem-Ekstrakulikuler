@extends('layouts.app')

@section('title', ($item['id_tagihan'] ? 'Edit Tagihan' : 'Tambah Tagihan') . ' — EkskulKu')

@section('content')
    @php($isEdit = $item['id_tagihan'] !== null)

    <h1>{{ $isEdit ? 'Edit Tagihan' : 'Tambah Tagihan' }} (Stub)</h1>
    <p><a href="{{ route('tagihan.index') }}">Kembali ke Daftar Tagihan</a></p>

    <form method="POST" action="{{ $isEdit ? route('tagihan.update', ['tagihan' => $item['id_tagihan']]) : route('tagihan.store') }}">
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <div>
            <label for="id_pendaftaran">Pendaftaran Disetujui</label>
            <select id="id_pendaftaran" name="id_pendaftaran" required>
                <option value="">-- Pilih Pendaftaran --</option>
                @foreach ($options['id_pendaftaran'] as $opt)
                    <option value="{{ $opt['value'] }}" @selected((string) old('id_pendaftaran', $item['id_pendaftaran']) === $opt['value'])>
                        {{ $opt['label'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="jenis_tagihan">Jenis Tagihan</label>
            <select id="jenis_tagihan" name="jenis_tagihan" required>
                <option value="">-- Pilih Jenis --</option>
                @foreach ($options['jenis_tagihan'] as $opt)
                    <option value="{{ $opt['value'] }}" @selected(old('jenis_tagihan', $item['jenis_tagihan']) === $opt['value'])>
                        {{ $opt['label'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="nominal">Nominal</label>
            <input id="nominal" type="text" name="nominal" value="{{ old('nominal', $item['nominal']) }}" required>
        </div>

        <div>
            <label for="periode">Periode</label>
            <input id="periode" type="text" name="periode" maxlength="30" value="{{ old('periode', $item['periode']) }}" required>
        </div>

        <div>
            <label for="tanggal_tagihan">Tanggal Tagihan</label>
            <input id="tanggal_tagihan" type="date" name="tanggal_tagihan" value="{{ old('tanggal_tagihan', $item['tanggal_tagihan']) }}" required>
        </div>

        <div>
            <label for="jatuh_tempo">Jatuh Tempo</label>
            <input id="jatuh_tempo" type="date" name="jatuh_tempo" value="{{ old('jatuh_tempo', $item['jatuh_tempo']) }}" required>
        </div>

        <button type="submit">{{ $isEdit ? 'Simpan Perubahan' : 'Buat Tagihan' }}</button>
    </form>
@endsection
