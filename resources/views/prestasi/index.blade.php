@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>Data Prestasi</h3>
            <p class="text-muted mb-0">Daftar pencapaian siswa dalam perlombaan.</p>
        </div>

        @if(in_array($viewer->role, ['admin', 'pembina'], true))
            <a href="{{ route('prestasi.create') }}" class="btn btn-primary">
                Tambah Prestasi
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
            Belum ada data prestasi.
        </div>
    @else
        <div class="card">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Siswa</th>
                            <th>Nama Lomba</th>
                            <th>Tanggal Lomba</th>
                            <th>Juara</th>
                            <th>Sertifikat</th>
                            <th>Keterangan</th>
                            @if(in_array($viewer->role, ['admin', 'pembina'], true))
                                <th>Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $index => $prestasi)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $prestasi->siswa?->nama ?? '-' }}</td>
                                <td>{{ $prestasi->lomba?->nama_lomba ?? '-' }}</td>
                                <td>{{ $prestasi->lomba?->tanggal?->format('d-m-Y') ?? '-' }}</td>
                                <td>{{ $prestasi->juara }}</td>
                                <td>
                                    @if($prestasi->sertifikat)
                                        <a
                                            href="{{ route('prestasi.sertifikat', $prestasi->id_prestasi) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            Lihat Sertifikat
                                        </a>
                                    @else   
                                        -
                                    @endif
                                </td>
                                <td>{{ $prestasi->keterangan ?? '-' }}</td>

                                @if(in_array($viewer->role, ['admin', 'pembina'], true))
                                    <td>
                                        <a
                                            href="{{ route('prestasi.edit', $prestasi->id_prestasi) }}"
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
        </div>
    @endif
</div>
@endsection
