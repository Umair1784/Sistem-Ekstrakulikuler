@extends('layouts.app')

@section('title', 'Rekap Laporan — EkskulKu')

@section('content')
    <h1>Rekap Laporan ({{ ucfirst($jenis) }}) — Stub</h1>
    <p><a href="{{ route('dashboard') }}">Kembali ke Dashboard</a></p>

    <form method="GET" action="{{ route('rekap.index') }}" class="mb-3">
        <div>
            <label for="jenis">Jenis Rekap</label>
            <select id="jenis" name="jenis">
                @foreach ($options['jenis'] as $opt)
                    <option value="{{ $opt['value'] }}" @selected($jenis === $opt['value'])>
                        {{ $opt['label'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="id_ekskul">Ekstrakurikuler</label>
            <select id="id_ekskul" name="id_ekskul">
                <option value="">Semua Ekstrakurikuler Berwenang</option>
                @foreach ($options['id_ekskul'] as $opt)
                    <option value="{{ $opt['value'] }}" @selected(($selectedEkskul ?? '') === $opt['value'])>
                        {{ $opt['label'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit">Tampilkan</button>
    </form>

    @if ($rows === [])
        <p>Belum ada data rekap untuk filter ini.</p>
    @else
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    @foreach (array_keys($rows[0]) as $col)
                        <th>{{ $col }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ $cell === null ? '-' : $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
