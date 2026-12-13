@extends('layouts.app')

@section('title', 'Absensi Ekstrakurikuler — EkskulKu')

@section('content')
    @php
        $rows = is_array($rows ?? null) ? $rows : [];
        $options = is_array($options ?? null) ? $options : [];
        $rekap = is_array($rekap ?? null) ? $rekap : [];
        $jadwalOptions = $options['id_jadwal'] ?? [];
        $pendaftaranOptions = $options['id_pendaftaran'] ?? [];
        $role = $viewer['role'] ?? null;
        $isAdmin = $role === 'admin';
        $isPembina = $role === 'pembina';
        $isSiswa = $role === 'siswa';
        $isOrangTua = $role === 'orang_tua';
        $canUseJadwalOptions = is_array($jadwalOptions) && $jadwalOptions !== [];
        $canUseManualOptions = $canUseJadwalOptions
            && is_array($pendaftaranOptions)
            && $pendaftaranOptions !== [];
        $subtitle = match ($role) {
            'admin' => 'Pantau catatan kehadiran seluruh ekstrakurikuler.',
            'pembina' => 'Catat dan verifikasi kehadiran pada ekstrakurikuler binaan.',
            'siswa' => 'Lihat riwayat absensi dan lakukan check-in kegiatan.',
            'orang_tua' => 'Lihat riwayat absensi anak yang sedang dipilih.',
            default => 'Lihat catatan absensi ekstrakurikuler.',
        };
        $attendanceStatuses = [
            'hadir' => 'Hadir',
            'izin' => 'Izin',
            'sakit' => 'Sakit',
            'alfa' => 'Alfa',
        ];
    @endphp

    <x-page-header
        title="Absensi Ekstrakurikuler"
        :subtitle="$subtitle"
    />

    @if ($isSiswa)
        <section class="ek-card mb-4" aria-labelledby="checkinTitle">
            <div class="ek-card-header">
                <h2 id="checkinTitle" class="ek-form-section-title">
                    <i class="bi bi-geo-alt me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                    Check-in Kegiatan
                </h2>
            </div>
            <div class="p-3 p-md-4">
                <form method="POST" action="{{ route('absensi.checkin') }}">
                    @csrf
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-8">
                            <label for="checkin_id_jadwal" class="form-label small fw-semibold ek-heading mb-1">
                                Jadwal <span class="text-danger">*</span>
                            </label>
                            <select
                                id="checkin_id_jadwal"
                                name="id_jadwal"
                                class="form-select @error('id_jadwal') is-invalid @enderror"
                                required
                            >
                                <option value="">Pilih jadwal</option>
                                @if (is_array($jadwalOptions))
                                    @foreach ($jadwalOptions as $option)
                                        <option
                                            value="{{ $option['value'] }}"
                                            @selected((string) old('id_jadwal', '') === (string) $option['value'])
                                        >
                                            {{ $option['label'] }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                            <x-field-error field="id_jadwal" />
                            @if (!$canUseJadwalOptions)
                                <div class="form-text">Pilihan jadwal belum tersedia.</div>
                            @endif
                        </div>
                        <div class="col-12 col-md-4">
                            <button
                                type="submit"
                                class="btn btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-2"
                                @disabled(!$canUseJadwalOptions)
                            >
                                <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                <span>Check-in</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    @endif

    @if ($isPembina)
        <section class="ek-card mb-4" aria-labelledby="manualAttendanceTitle">
            <div class="ek-card-header">
                <h2 id="manualAttendanceTitle" class="ek-form-section-title">
                    <i class="bi bi-pencil-square me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                    Pencatatan Absensi Manual
                </h2>
            </div>
            <div class="p-3 p-md-4">
                <form method="POST" action="{{ route('absensi.manual') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12 col-lg-6">
                            <label for="manual_id_pendaftaran" class="form-label small fw-semibold ek-heading mb-1">
                                Anggota <span class="text-danger">*</span>
                            </label>
                            <select
                                id="manual_id_pendaftaran"
                                name="id_pendaftaran"
                                class="form-select @error('id_pendaftaran') is-invalid @enderror"
                                required
                            >
                                <option value="">Pilih anggota</option>
                                @if (is_array($pendaftaranOptions))
                                    @foreach ($pendaftaranOptions as $option)
                                        <option
                                            value="{{ $option['value'] }}"
                                            @selected((string) old('id_pendaftaran', '') === (string) $option['value'])
                                        >
                                            {{ $option['label'] }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                            <x-field-error field="id_pendaftaran" />
                        </div>

                        <div class="col-12 col-lg-6">
                            <label for="manual_id_jadwal" class="form-label small fw-semibold ek-heading mb-1">
                                Jadwal <span class="text-danger">*</span>
                            </label>
                            <select
                                id="manual_id_jadwal"
                                name="id_jadwal"
                                class="form-select @error('id_jadwal') is-invalid @enderror"
                                required
                            >
                                <option value="">Pilih jadwal</option>
                                @if (is_array($jadwalOptions))
                                    @foreach ($jadwalOptions as $option)
                                        <option
                                            value="{{ $option['value'] }}"
                                            @selected((string) old('id_jadwal', '') === (string) $option['value'])
                                        >
                                            {{ $option['label'] }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                            <x-field-error field="id_jadwal" />
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="manual_tanggal" class="form-label small fw-semibold ek-heading mb-1">
                                Tanggal <span class="text-danger">*</span>
                            </label>
                            <input
                                id="manual_tanggal"
                                type="date"
                                name="tanggal"
                                value="{{ old('tanggal', '') }}"
                                class="form-control @error('tanggal') is-invalid @enderror"
                                required
                            >
                            <x-field-error field="tanggal" />
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="manual_status_kehadiran" class="form-label small fw-semibold ek-heading mb-1">
                                Status Kehadiran <span class="text-danger">*</span>
                            </label>
                            <select
                                id="manual_status_kehadiran"
                                name="status_kehadiran"
                                class="form-select @error('status_kehadiran') is-invalid @enderror"
                                required
                            >
                                <option value="">Pilih status</option>
                                @foreach ($attendanceStatuses as $statusValue => $statusLabel)
                                    <option
                                        value="{{ $statusValue }}"
                                        @selected(old('status_kehadiran', '') === $statusValue)
                                    >
                                        {{ $statusLabel }}
                                    </option>
                                @endforeach
                            </select>
                            <x-field-error field="status_kehadiran" />
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="manual_keterangan" class="form-label small fw-semibold ek-heading mb-1">Keterangan</label>
                            <input
                                id="manual_keterangan"
                                type="text"
                                name="keterangan"
                                value="{{ old('keterangan', '') }}"
                                class="form-control @error('keterangan') is-invalid @enderror"
                            >
                            <x-field-error field="keterangan" />
                        </div>

                        <div class="col-12 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
                            @if (!$canUseManualOptions)
                                <span class="small" style="color: var(--ek-text-muted);">
                                    Pilihan anggota atau jadwal belum tersedia.
                                </span>
                            @else
                                <span></span>
                            @endif
                            <button
                                type="submit"
                                class="btn btn-primary px-3 d-inline-flex align-items-center justify-content-center gap-2"
                                @disabled(!$canUseManualOptions)
                            >
                                <i class="bi bi-save" aria-hidden="true"></i>
                                <span>Simpan Absensi</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    @endif

    <section class="mb-4" aria-label="Rekap kehadiran">
        <h2 class="h5 fw-bold ek-heading mb-2">Rekap Kehadiran</h2>
        @if (count($rekap) > 0)
            <div class="ek-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover ek-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Siswa</th>
                                <th scope="col">Ekstrakurikuler</th>
                                <th scope="col">Hadir</th>
                                <th scope="col">Izin</th>
                                <th scope="col">Sakit</th>
                                <th scope="col">Alfa</th>
                                <th scope="col">Total Tercatat</th>
                                <th scope="col">Persentase Hadir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rekap as $summary)
                                <tr>
                                    <td>
                                        <div class="fw-semibold ek-heading">{{ $summary['nama_siswa'] ?? '—' }}</div>
                                        <div class="small" style="color: var(--ek-text-muted);">
                                            ID Siswa: {{ $summary['id_siswa'] ?? '—' }}
                                        </div>
                                    </td>
                                    <td>
                                        <div>{{ $summary['nama_ekskul'] ?? '—' }}</div>
                                        <div class="small" style="color: var(--ek-text-muted);">
                                            ID Ekskul: {{ $summary['id_ekskul'] ?? '—' }}
                                        </div>
                                    </td>
                                    <td>{{ $summary['hadir'] ?? '—' }}</td>
                                    <td>{{ $summary['izin'] ?? '—' }}</td>
                                    <td>{{ $summary['sakit'] ?? '—' }}</td>
                                    <td>{{ $summary['alfa'] ?? '—' }}</td>
                                    <td>{{ $summary['total_terverifikasi'] ?? '—' }}</td>
                                    <td>
                                        {{ isset($summary['persentase_hadir']) ? $summary['persentase_hadir'] . '%' : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <x-empty-state
                icon="bi-clipboard-data"
                title="Belum ada rekap kehadiran"
                description="Rekap akan muncul setelah terdapat data absensi yang terverifikasi."
            />
        @endif
    </section>

    <section aria-label="Riwayat absensi">
        <h2 class="h5 fw-bold ek-heading mb-2">Riwayat Absensi</h2>
        @if ($rows === [])
            <x-empty-state
                icon="bi-clipboard-x"
                title="Belum ada catatan absensi"
                description="Belum ada data absensi yang tersedia untuk ditampilkan."
            />
        @else
            <div class="ek-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover ek-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Siswa</th>
                                <th scope="col">Ekstrakurikuler</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Check-in</th>
                                <th scope="col">Status</th>
                                <th scope="col">Keterangan</th>
                                <th scope="col">Verifikasi</th>
                                @if ($isPembina)
                                    <th scope="col">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td>
                                        <div class="fw-semibold ek-heading">{{ $row['nama_siswa'] ?? '—' }}</div>
                                        <div class="small" style="color: var(--ek-text-muted);">
                                            ID Pendaftaran: {{ $row['id_pendaftaran'] ?? '—' }}
                                        </div>
                                    </td>
                                    <td>
                                        <div>{{ $row['nama_ekskul'] ?? '—' }}</div>
                                        <div class="small" style="color: var(--ek-text-muted);">
                                            Jadwal: {{ $row['id_jadwal'] ?? '—' }}
                                        </div>
                                    </td>
                                    <td class="text-nowrap">{{ $row['tanggal'] ?? '—' }}</td>
                                    <td class="text-nowrap">{{ $row['waktu_checkin'] ?? '—' }}</td>
                                    <td><x-badge :status="$row['status_kehadiran'] ?? null" /></td>
                                    <td>{{ $row['keterangan'] ?? '—' }}</td>
                                    <td>
                                        <div class="small text-nowrap">{{ $row['waktu_verifikasi'] ?? '—' }}</div>
                                        <div class="small" style="color: var(--ek-text-muted);">
                                            ID Verifikator: {{ $row['id_user_verifikator'] ?? '—' }}
                                        </div>
                                    </td>
                                    @if ($isPembina)
                                        <td>
                                            @if (($row['status_kehadiran'] ?? null) === 'menunggu_verifikasi')
                                                <form
                                                    method="POST"
                                                    action="{{ route('absensi.verifikasi', ['absensi' => $row['id_absensi']]) }}"
                                                    class="d-flex flex-column gap-2"
                                                >
                                                    @csrf
                                                    @method('PATCH')
                                                    <select
                                                        name="status_kehadiran"
                                                        class="form-select form-select-sm @error('status_kehadiran') is-invalid @enderror"
                                                        aria-label="Status verifikasi untuk absensi {{ $row['id_absensi'] }}"
                                                        required
                                                    >
                                                        <option value="">Pilih status</option>
                                                        @foreach ($attendanceStatuses as $statusValue => $statusLabel)
                                                            <option
                                                                value="{{ $statusValue }}"
                                                                @selected(old('status_kehadiran', '') === $statusValue)
                                                            >
                                                                {{ $statusLabel }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <input
                                                        type="text"
                                                        name="keterangan"
                                                        value="{{ old('keterangan', $row['keterangan'] ?? '') }}"
                                                        class="form-control form-control-sm @error('keterangan') is-invalid @enderror"
                                                        aria-label="Keterangan verifikasi untuk absensi {{ $row['id_absensi'] }}"
                                                        placeholder="Keterangan (opsional)"
                                                    >
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        Verifikasi
                                                    </button>
                                                </form>
                                            @else
                                                <span class="small" style="color: var(--ek-text-muted);">—</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
@endsection
