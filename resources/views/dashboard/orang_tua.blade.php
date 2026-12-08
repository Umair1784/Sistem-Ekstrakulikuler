@extends('layouts.app')

@section('title', 'Dashboard Orang Tua — EkskulKu')

@section('content')
    <h1>Dashboard Orang Tua (Stub)</h1>

    @if (!empty($anak))
        <form method="POST" action="{{ route('orang-tua.anak.select') }}">
            @csrf
            <label for="id_siswa">Pilih Anak:</label>
            <select id="id_siswa" name="id_siswa">
                @foreach ($anak as $child)
                    <option value="{{ $child['id_siswa'] }}" @selected(($anakAktif['id_siswa'] ?? null) === $child['id_siswa'])>
                        {{ $child['nama'] }} (NISN: {{ $child['nisn'] }}, Kelas {{ $child['kelas'] }})
                    </option>
                @endforeach
            </select>
            <button type="submit">Pilih</button>
        </form>
    @else
        <p>Belum ada data anak terhubung.</p>
    @endif

    @if ($anakAktif !== null)
        <p>Anak aktif: <strong>{{ $anakAktif['nama'] }}</strong> ({{ $anakAktif['nisn'] }})</p>
    @endif

    <pre>{{ json_encode($summary, JSON_PRETTY_PRINT) }}</pre>
    <nav>
        <a href="{{ route('ekstrakurikuler.index') }}">Ekstrakurikuler</a> |
        <a href="{{ route('anggota.index') }}">Anggota</a> |
        <a href="{{ route('jadwal.index') }}">Jadwal</a> |
        <a href="{{ route('pengumuman.index') }}">Pengumuman</a> |
        <a href="{{ route('absensi.index') }}">Absensi</a> |
        <a href="{{ route('tagihan.index') }}">Tagihan</a> |
        <a href="{{ route('lomba.index') }}">Lomba</a> |
        <a href="{{ route('prestasi.index') }}">Prestasi</a>
    </nav>
@endsection
