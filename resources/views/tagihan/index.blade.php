@extends('layouts.app')

@section('title', 'Daftar Tagihan — EkskulKu')

@section('content')
    <h1>Daftar Tagihan (Stub)</h1>

    <p>
        @if (($viewer['role'] ?? null) === 'admin')
            <a href="{{ route('tagihan.create') }}">Tambah Tagihan</a> |
        @endif
        <a href="{{ route('dashboard') }}">Kembali ke Dashboard</a>
    </p>

    @if ($rows === [])
        <p>Belum ada data tagihan.</p>
    @else
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Siswa</th>
                    <th>Ekskul</th>
                    <th>Jenis</th>
                    <th>Periode</th>
                    <th>Nominal</th>
                    <th>Terverifikasi</th>
                    <th>Sisa</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['id_tagihan'] }}</td>
                        <td>{{ $row['nama_siswa'] }}</td>
                        <td>{{ $row['nama_ekskul'] }}</td>
                        <td>{{ $row['jenis_tagihan'] }}</td>
                        <td>{{ $row['periode'] }}</td>
                        <td>{{ $row['nominal'] }}</td>
                        <td>{{ $row['total_terverifikasi'] }}</td>
                        <td>{{ $row['sisa_tagihan'] }}</td>
                        <td>{{ $row['status_tagihan'] }}</td>
                        <td>
                            <a href="{{ route('pembayaran.index', ['tagihan' => $row['id_tagihan']]) }}">Pembayaran</a>
                            @if (($viewer['role'] ?? null) === 'admin')
                                | <a href="{{ route('tagihan.edit', ['tagihan' => $row['id_tagihan']]) }}">Edit</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
