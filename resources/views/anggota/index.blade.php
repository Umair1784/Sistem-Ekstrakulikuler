@extends('layouts.app')

@section('title', 'Daftar Anggota — EkskulKu')

@section('content')
    @php
        $rows = $rows ?? [];
        $role = $viewer['role'] ?? null;
        $totalCount = count($rows);
        $subtitle = match ($role) {
            'admin' => 'Lihat daftar anggota dari seluruh ekstrakurikuler.',
            'pembina' => 'Lihat anggota pada ekstrakurikuler yang Anda bina.',
            'siswa' => 'Lihat informasi keanggotaan ekstrakurikuler Anda.',
            'orang_tua' => 'Lihat informasi keanggotaan anak yang sedang dipilih.',
            default => 'Daftar anggota ekstrakurikuler.',
        };
    @endphp

    <x-page-header
        title="Daftar Anggota"
        :subtitle="$subtitle"
    />

    <section aria-label="Ringkasan anggota" class="mb-4">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-2">
            <div class="col">
                <x-stat-card
                    label="Anggota Terdaftar"
                    :value="$totalCount"
                    icon="bi-people-fill"
                    tone="midnight"
                    hint="Jumlah anggota pada daftar ini"
                />
            </div>
        </div>
    </section>

    <section aria-label="Daftar anggota ekstrakurikuler">
        @if ($rows === [])
            <x-empty-state
                icon="bi-people"
                title="Belum ada anggota"
                description="Belum ada anggota yang tersedia untuk ditampilkan."
            />
        @else
            <div class="ek-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover ek-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Nama Siswa</th>
                                <th scope="col">NISN</th>
                                <th scope="col">Kelas</th>
                                <th scope="col">Ekstrakurikuler</th>
                                <th scope="col">Tanggal Daftar</th>
                                <th scope="col">Tahun Ajaran</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row['nama_siswa'] ?? '—' }}</td>
                                    <td>{{ $row['nisn'] ?? '—' }}</td>
                                    <td>{{ $row['kelas'] ?? '—' }}</td>
                                    <td>{{ $row['nama_ekskul'] ?? '—' }}</td>
                                    <td>{{ $row['tanggal_daftar'] ?? '—' }}</td>
                                    <td>{{ $row['tahun_ajaran'] ?? '—' }}</td>
                                    <td><x-badge :status="$row['status'] ?? null" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
@endsection
