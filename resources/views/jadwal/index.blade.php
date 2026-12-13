@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>Jadwal Ekstrakurikuler</h3>
            <p class="text-muted mb-0">
                Daftar jadwal kegiatan ekstrakurikuler.
            </p>
        </div>

        @if(in_array($viewer->role, ['admin', 'pembina'], true))
            <a href="{{ route('jadwal.create') }}" class="btn btn-primary">
                Tambah Jadwal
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
            Belum ada jadwal ekstrakurikuler.
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Ekstrakurikuler</th>
                        <th>Pembina</th>
                        <th>Hari</th>
                        <th>Jam Mulai</th>
                        <th>Jam Selesai</th>
                        <th>Lokasi</th>
                        @if(in_array($viewer->role, ['admin', 'pembina'], true))
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $index => $row)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $row->ekstrakurikuler?->nama_ekskul ?? '-' }}</td>
                            <td>{{ $row->ekstrakurikuler?->pembina?->nama_pembina ?? '-' }}</td>
                            <td>{{ $row->hari }}</td>
                            <td>{{ substr((string) $row->jam_mulai, 0, 5) }}</td>
                            <td>{{ substr((string) $row->jam_selesai, 0, 5) }}</td>
                            <td>{{ $row->lokasi }}</td>

                            @if(in_array($viewer->role, ['admin', 'pembina'], true))
                                <td>
                                    <a
                                        href="{{ route('jadwal.edit', $row->id_jadwal) }}"
                                        class="btn btn-sm btn-warning"
                                    >
                                        Edit
                                    </a>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection