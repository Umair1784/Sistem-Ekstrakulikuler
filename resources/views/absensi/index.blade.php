@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="mb-4">
        <h3>Data Absensi</h3>
        <p class="text-muted mb-0">
            Informasi kehadiran kegiatan ekstrakurikuler.
        </p>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Check-in Siswa --}}
    @if($viewer->role === 'siswa')
        <div class="card mb-4">
            <div class="card-header">
                Check-in Kehadiran
            </div>

            <div class="card-body">
                <form action="{{ route('absensi.checkin') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="id_jadwal" class="form-label">
                            Pilih Jadwal
                        </label>

                        <select
                            name="id_jadwal"
                            id="id_jadwal"
                            class="form-select"
                            required
                        >
                            <option value="">Pilih jadwal kegiatan</option>

                            @foreach($jadwalOptions as $jadwal)
                                <option
                                    value="{{ $jadwal->id_jadwal }}"
                                    @selected(old('id_jadwal') == $jadwal->id_jadwal)
                                >
                                    {{ $jadwal->ekstrakurikuler?->nama_ekskul }}
                                    - {{ $jadwal->hari }}
                                    ({{ substr((string) $jadwal->jam_mulai, 0, 5) }}
                                    - {{ substr((string) $jadwal->jam_selesai, 0, 5) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Check-in
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Form Pencatatan Manual Pembina --}}
    @if($viewer->role === 'pembina')
        <div class="card mb-4">
            <div class="card-header">
                Catat Kehadiran Manual
            </div>

            <div class="card-body">
                <form action="{{ route('absensi.manual') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="id_pendaftaran" class="form-label">
                            Siswa Terdaftar
                        </label>

                        <select
                            name="id_pendaftaran"
                            id="id_pendaftaran"
                            class="form-select"
                            required
                        >
                            <option value="">Pilih siswa</option>

                            @foreach($pendaftaranOptions as $pendaftaran)
                                <option
                                    value="{{ $pendaftaran->id_pendaftaran }}"
                                    @selected(old('id_pendaftaran') == $pendaftaran->id_pendaftaran)
                                >
                                    {{ $pendaftaran->siswa?->nama }}
                                    - {{ $pendaftaran->ekstrakurikuler?->nama_ekskul }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="jadwal_manual" class="form-label">
                            Jadwal
                        </label>

                        <select
                            name="id_jadwal"
                            id="jadwal_manual"
                            class="form-select"
                            required
                        >
                            <option value="">Pilih jadwal</option>

                            @foreach($jadwalOptions as $jadwal)
                                <option
                                    value="{{ $jadwal->id_jadwal }}"
                                    @selected(old('id_jadwal') == $jadwal->id_jadwal)
                                >
                                    {{ $jadwal->ekstrakurikuler?->nama_ekskul }}
                                    - {{ $jadwal->hari }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="status_kehadiran" class="form-label">
                            Status Kehadiran
                        </label>

                        <select
                            name="status_kehadiran"
                            id="status_kehadiran"
                            class="form-select"
                            required
                        >
                            <option value="">Pilih status</option>
                            <option value="hadir">Hadir</option>
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                            <option value="alfa">Alfa</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="keterangan_manual" class="form-label">
                            Keterangan
                        </label>

                        <textarea
                            name="keterangan"
                            id="keterangan_manual"
                            class="form-control"
                            rows="2"
                        >{{ old('keterangan') }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Simpan Kehadiran
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Tabel Absensi --}}
    <div class="card">
        <div class="card-header">
            Riwayat Kehadiran
        </div>

        <div class="card-body">
            @if($rows->isEmpty())
                <div class="alert alert-info mb-0">
                    Belum ada data absensi.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Siswa</th>
                                <th>Ekstrakurikuler</th>
                                <th>Hari</th>
                                <th>Tanggal</th>
                                <th>Check-in</th>
                                <th>Status</th>
                                <th>Keterangan</th>
                                <th>Verifikator</th>

                                @if($viewer->role === 'pembina')
                                    <th>Aksi</th>
                                @endif
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($rows as $index => $row)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $row->pendaftaran?->siswa?->nama ?? '-' }}</td>
                                    <td>{{ $row->pendaftaran?->ekstrakurikuler?->nama_ekskul ?? '-' }}</td>
                                    <td>{{ $row->jadwal?->hari ?? '-' }}</td>
                                    <td>{{ $row->tanggal?->format('d-m-Y') }}</td>
                                    <td>
                                        {{ $row->waktu_checkin?->format('H:i') ?? '-' }}
                                    </td>
                                    <td>
                                        {{ str_replace('_', ' ', ucfirst($row->status_kehadiran)) }}
                                    </td>
                                    <td>{{ $row->keterangan ?? '-' }}</td>
                                    <td>{{ $row->verifikator?->nama ?? '-' }}</td>

                                    @if($viewer->role === 'pembina')
                                        <td>
                                            @if($row->status_kehadiran === 'menunggu_verifikasi')
                                                <form
                                                    action="{{ route('absensi.verifikasi', $row->id_absensi) }}"
                                                    method="POST"
                                                >
                                                    @csrf
                                                    @method('PATCH')

                                                    <select
                                                        name="status_kehadiran"
                                                        class="form-select form-select-sm mb-2"
                                                        required
                                                    >
                                                        <option value="hadir">Hadir</option>
                                                        <option value="izin">Izin</option>
                                                        <option value="sakit">Sakit</option>
                                                        <option value="alfa">Alfa</option>
                                                    </select>

                                                    <input
                                                        type="text"
                                                        name="keterangan"
                                                        class="form-control form-control-sm mb-2"
                                                        placeholder="Keterangan"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-success"
                                                    >
                                                        Verifikasi
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted">Sudah diproses</span>
                                            @endif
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
