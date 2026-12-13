@extends('layouts.app')

@section('title', 'Pendaftaran — EkskulKu')

@section('content')
    <h1>Daftar Pendaftaran Ekstrakurikuler</h1>

    <p>
        <a href="{{ route('dashboard') }}">Kembali ke Dashboard</a>
    </p>

    @if (session('success'))
        <p>{{ session('success') }}</p>
    @endif

    @if ($errors->any())
        <div>
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if (($viewer['role'] ?? null) === 'siswa')
        <h2>Ajukan Pendaftaran</h2>

        <form method="POST" action="{{ route('pendaftaran.store') }}">
            @csrf

            <div>
                <label for="id_ekskul">Pilih Ekstrakurikuler</label>

                <select id="id_ekskul" name="id_ekskul" required>
                    <option value="">-- Pilih Ekstrakurikuler --</option>

                    @foreach ($ekstrakurikuler as $ekskul)
                        <option value="{{ $ekskul->id_ekskul }}"
                            @selected((string) old('id_ekskul') === (string) $ekskul->id_ekskul)>
                            {{ $ekskul->nama_ekskul }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit">Ajukan Pendaftaran</button>
        </form>
    @endif

    <h2>Riwayat Pendaftaran</h2>

    @if ($rows->isEmpty())
        <p>Belum ada data pendaftaran.</p>
    @else
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Siswa</th>
                    <th>Ekstrakurikuler</th>
                    <th>Tanggal Daftar</th>
                    <th>Tahun Ajaran</th>
                    <th>Status</th>

                    @if (($viewer['role'] ?? null) === 'admin')
                        <th>Aksi</th>
                    @endif
                </tr>
            </thead>

            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row->id_pendaftaran }}</td>
                        <td>{{ $row->siswa?->nama ?? '-' }}</td>
                        <td>{{ $row->ekstrakurikuler?->nama_ekskul ?? '-' }}</td>
                        <td>{{ $row->tanggal_daftar?->format('d-m-Y') ?? '-' }}</td>
                        <td>{{ $row->tahun_ajaran }}</td>
                        <td>{{ ucfirst($row->status) }}</td>

                        @if (($viewer['role'] ?? null) === 'admin')
                            <td>
                                @if ($row->status === 'pending')
                                    <form method="POST"
                                        action="{{ route('pendaftaran.keputusan', ['pendaftaran' => $row->id_pendaftaran]) }}">
                                        @csrf
                                        @method('PATCH')

                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit">Setujui</button>
                                    </form>

                                    <form method="POST"
                                        action="{{ route('pendaftaran.keputusan', ['pendaftaran' => $row->id_pendaftaran]) }}">
                                        @csrf
                                        @method('PATCH')

                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit">Tolak</button>
                                    </form>
                                @else
                                    Tidak ada tindakan
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
