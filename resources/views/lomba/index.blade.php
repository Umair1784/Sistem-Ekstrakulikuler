@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>Data Lomba</h3>
            <p class="text-muted mb-0">Daftar kegiatan perlombaan ekstrakurikuler.</p>
        </div>

        @if(in_array($viewer->role, ['admin', 'pembina'], true))
            <a href="{{ route('lomba.create') }}" class="btn btn-primary">
                Tambah Lomba
            </a>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($rows->isEmpty())
        <div class="alert alert-info">
            Belum ada data lomba.
        </div>
    @else
        <div class="card">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Lomba</th>
                            <th>Ekstrakurikuler</th>
                            <th>Tanggal</th>
                            <th>Tingkat</th>
                            <th>Lokasi</th>
                            @if(in_array($viewer->role, ['admin', 'pembina'], true))
                                <th>Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $index => $lomba)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $lomba->nama_lomba }}</td>
                                <td>{{ $lomba->ekstrakurikuler?->nama_ekskul ?? '-' }}</td>
                                <td>{{ $lomba->tanggal?->format('d-m-Y') }}</td>
                                <td>{{ $lomba->tingkat }}</td>
                                <td>{{ $lomba->lokasi ?? '-' }}</td>

                                @if(in_array($viewer->role, ['admin', 'pembina'], true))
                                    <td>
                                        <a href="{{ route('lomba.edit', $lomba->id_lomba) }}"
                                           class="btn btn-sm btn-warning">
                                            Edit
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
