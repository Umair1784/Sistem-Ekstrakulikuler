@extends('layouts.app')

@section('title', 'Data Ekstrakurikuler')

@section('content')
<div class="container-fluid">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="mb-1">Data Ekstrakurikuler</h4>
            <p class="text-muted mb-0">
                Daftar kegiatan ekstrakurikuler yang tersedia di sekolah.
            </p>
        </div>

        @if (auth()->user()?->role === 'admin')
            <a href="{{ route('ekstrakurikuler.create') }}"
               class="btn btn-primary">
                Tambah Ekstrakurikuler
            </a>
        @endif
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            @if ($items->isEmpty())
                <div class="text-center py-5">
                    <h6 class="mb-2">Belum Ada Data Ekstrakurikuler</h6>
                    <p class="text-muted mb-0">
                        Data ekstrakurikuler belum tersedia.
                    </p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th width="60">No.</th>
                                <th>Nama Ekstrakurikuler</th>
                                <th>Pembina</th>
                                <th>Deskripsi</th>
                                @if (auth()->user()?->role === 'admin')
                                    <th width="120">Aksi</th>
                                @endif
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($items as $index => $item)
                                <tr>
                                    <td>{{ $index + 1 }}</td>

                                    <td>
                                        <strong>{{ $item->nama_ekskul }}</strong>
                                    </td>

                                    <td>
                                        {{ $item->pembina?->nama_pembina ?? '-' }}
                                    </td>

                                    <td>
                                        {{ $item->deskripsi ?: '-' }}
                                    </td>

                                    @if (auth()->user()?->role === 'admin')
                                        <td>
                                            <a href="{{ route('ekstrakurikuler.edit', $item->getKey()) }}"
                                               class="btn btn-sm btn-outline-primary">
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
    </div>

</div>
@endsection
