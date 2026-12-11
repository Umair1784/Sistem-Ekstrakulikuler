@extends('layouts.app')

@section('title', 'Pengumuman — EkskulKu')

@section('content')
    <h1>Daftar Pengumuman (Stub)</h1>

    <p>
        @if (in_array($viewer['role'] ?? null, ['admin', 'pembina'], true))
            <a href="{{ route('pengumuman.create') }}">Tambah Pengumuman</a> |
        @endif
        <a href="{{ route('dashboard') }}">Kembali ke Dashboard</a>
    </p>

    @if ($rows === [])
        <p>Belum ada pengumuman.</p>
    @else
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ekstrakurikuler</th>
                    <th>Judul</th>
                    <th>Isi</th>
                    <th>Pembuat</th>
                    <th>Tanggal Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['id_pengumuman'] }}</td>
                        <td>{{ $row['nama_ekskul'] ?? 'Umum' }}</td>
                        <td>{{ $row['judul'] }}</td>
                        <td>{{ $row['isi'] }}</td>
                        <td>{{ $row['nama_pembuat'] }}</td>
                        <td>{{ $row['tanggal_dibuat'] }}</td>
                        <td>
                            @if (in_array($viewer['role'] ?? null, ['admin', 'pembina'], true))
                                <a href="{{ route('pengumuman.edit', ['pengumuman' => $row['id_pengumuman']]) }}">Edit</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
