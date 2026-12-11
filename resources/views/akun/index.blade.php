@extends('layouts.app')

@section('title', 'Kelola Akun — EkskulKu')

@section('content')
    <h1>Daftar Akun (Stub)</h1>

    <p>
        <a href="{{ route('akun.create') }}">Tambah Akun</a> |
        <a href="{{ route('dashboard') }}">Kembali ke Dashboard</a>
    </p>

    @if ($rows === [])
        <p>Belum ada data akun.</p>
    @else
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Profil</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['id_user'] }}</td>
                        <td>{{ $row['nama'] }}</td>
                        <td>{{ $row['email'] }}</td>
                        <td>{{ $row['role'] }}</td>
                        <td>{{ $row['status_akun'] }}</td>
                        <td><code>{{ json_encode($row['profil']) }}</code></td>
                        <td><a href="{{ route('akun.edit', ['user' => $row['id_user']]) }}">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
