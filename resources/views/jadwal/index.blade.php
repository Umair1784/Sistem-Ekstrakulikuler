@extends('layouts.app')

@section('title', 'Jadwal Ekstrakurikuler — EkskulKu')

@section('content')
    @php
        $rows = $rows ?? [];
        $role = $viewer['role'] ?? null;
        $subtitle = match ($role) {
            'admin' => 'Lihat jadwal kegiatan seluruh ekstrakurikuler.',
            'pembina' => 'Lihat jadwal kegiatan ekstrakurikuler yang Anda bina.',
            'siswa' => 'Lihat jadwal kegiatan ekstrakurikuler Anda.',
            'orang_tua' => 'Lihat jadwal ekstrakurikuler anak yang sedang dipilih.',
            default => 'Lihat jadwal kegiatan ekstrakurikuler.',
        };
        $canCreate = in_array($role, ['admin', 'pembina'], true);
    @endphp

    <x-page-header
        title="Jadwal Ekstrakurikuler"
        :subtitle="$subtitle"
    >
        @if ($canCreate)
            <x-slot:actions>
                <a href="{{ route('jadwal.create') }}" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Tambah Jadwal</span>
                </a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <section aria-label="Daftar jadwal ekstrakurikuler">
        @if ($rows === [])
            <x-empty-state
                icon="bi-calendar-x"
                title="Belum ada jadwal"
                description="Belum ada jadwal ekstrakurikuler yang tersedia."
            />
        @else
            <div class="ek-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover ek-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Ekstrakurikuler</th>
                                <th scope="col">Hari</th>
                                <th scope="col">Waktu</th>
                                <th scope="col">Lokasi</th>
                                <th scope="col">ID Jadwal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td>
                                        <div class="fw-semibold ek-heading">{{ $row['nama_ekskul'] ?? '—' }}</div>
                                        <div class="small" style="color: var(--ek-text-muted);">
                                            ID Ekskul: {{ $row['id_ekskul'] ?? '—' }}
                                        </div>
                                    </td>
                                    <td class="text-nowrap">{{ $row['hari'] ?? '—' }}</td>
                                    <td class="text-nowrap">
                                        {{ $row['jam_mulai'] ?? '—' }} – {{ $row['jam_selesai'] ?? '—' }}
                                    </td>
                                    <td>{{ $row['lokasi'] ?? '—' }}</td>
                                    <td class="text-nowrap">{{ $row['id_jadwal'] ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
@endsection
