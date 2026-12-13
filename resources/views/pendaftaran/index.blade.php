@extends('layouts.app')

@section('title', 'Pendaftaran Ekstrakurikuler — EkskulKu')

@section('content')
    @php
        $rows = $rows ?? [];
        $options = $options ?? [];
        $ekskulOptions = $options['id_ekskul'] ?? [];
        $isAdmin = ($viewer['role'] ?? null) === 'admin';
        $isSiswa = ($viewer['role'] ?? null) === 'siswa';
        $totalCount = count($rows);
        $pendingCount = 0;

        foreach ($rows as $row) {
            if (($row['status'] ?? null) === 'menunggu') {
                $pendingCount++;
            }
        }
    @endphp

    <x-page-header
        title="Pendaftaran Ekstrakurikuler"
        :subtitle="$isAdmin
            ? 'Tinjau daftar pendaftaran dan berikan keputusan sesuai statusnya.'
            : 'Ajukan pilihan ekstrakurikuler dan pantau status pendaftaran Anda.'"
    />

    @if ($isSiswa)
        <section class="ek-card mb-4" aria-labelledby="pendaftaranFormTitle">
            <div class="ek-card-header">
                <h2 id="pendaftaranFormTitle" class="ek-form-section-title">
                    <i class="bi bi-send me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                    Ajukan Pendaftaran
                </h2>
            </div>

            <div class="p-3 p-md-4">
                <p class="small mb-3" style="color: var(--ek-text-muted);">
                    Setiap siswa maksimal mengikuti dua ekstrakurikuler dan tidak boleh mendaftar dua kali pada
                    ekstrakurikuler yang sama dalam tahun ajaran yang sama. Aturan ini diperiksa oleh sistem saat pengajuan.
                </p>

                <form method="POST" action="{{ route('pendaftaran.store') }}">
                    @csrf
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-8 col-lg-9">
                            <label for="id_ekskul" class="form-label small fw-semibold ek-heading mb-1">
                                Ekstrakurikuler <span class="text-danger">*</span>
                            </label>
                            <select
                                id="id_ekskul"
                                name="id_ekskul"
                                class="form-select @error('id_ekskul') is-invalid @enderror"
                                required
                            >
                                <option value="">Pilih ekstrakurikuler</option>
                                @foreach ($ekskulOptions as $option)
                                    <option
                                        value="{{ $option['value'] }}"
                                        @selected((string) old('id_ekskul', '') === (string) $option['value'])
                                    >
                                        {{ $option['label'] }}
                                    </option>
                                @endforeach
                            </select>
                            <x-field-error field="id_ekskul" />
                            @if ($ekskulOptions === [])
                                <div class="form-text">Belum ada pilihan ekstrakurikuler yang tersedia.</div>
                            @endif
                        </div>
                        <div class="col-12 col-md-4 col-lg-3">
                            <button type="submit" class="btn btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-send" aria-hidden="true"></i>
                                <span>Ajukan Pendaftaran</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    @endif

    <section aria-label="Ringkasan pendaftaran" class="mb-4">
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-2">
            <div class="col">
                <x-stat-card
                    label="Total Pendaftaran"
                    :value="$totalCount"
                    icon="bi-clipboard-check"
                    tone="primary"
                    hint="Data yang tersedia pada daftar ini"
                />
            </div>
            <div class="col">
                <x-stat-card
                    label="Menunggu Keputusan"
                    :value="$pendingCount"
                    icon="bi-hourglass-split"
                    tone="warning"
                    hint="Pendaftaran dengan status menunggu"
                />
            </div>
        </div>
    </section>

    @if ($isAdmin)
        <x-field-error field="keputusan" class="mb-3" />
    @endif

    <section aria-label="Daftar pendaftaran">
        @if ($rows === [])
            <x-empty-state
                icon="bi-clipboard-x"
                title="Belum ada pendaftaran"
                description="Belum ada data pendaftaran yang tersedia untuk ditampilkan."
            />
        @else
            <div class="row g-3">
                @foreach ($rows as $row)
                    <div class="col-12">
                        <article class="ek-card">
                            <div class="p-3 p-md-4">
                                <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3">
                                    <div class="min-w-0">
                                        <h2 class="h5 fw-bold ek-heading mb-1">
                                            {{ $row['nama_ekskul'] ?? '—' }}
                                        </h2>
                                        <div class="small" style="color: var(--ek-text-muted);">
                                            <i class="bi bi-person me-1" aria-hidden="true"></i>
                                            {{ $row['nama_siswa'] ?? '—' }}
                                        </div>
                                    </div>
                                    <x-badge :status="$row['status'] ?? null" />
                                </div>

                                <div class="row g-3 mt-1">
                                    <div class="col-12 col-sm-6 col-lg-3">
                                        <div class="small fw-semibold ek-heading">NISN</div>
                                        <div class="small">{{ $row['nisn'] ?? '—' }}</div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-3">
                                        <div class="small fw-semibold ek-heading">Kelas</div>
                                        <div class="small">{{ $row['kelas'] ?? '—' }}</div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-3">
                                        <div class="small fw-semibold ek-heading">Tanggal Daftar</div>
                                        <div class="small">{{ $row['tanggal_daftar'] ?? '—' }}</div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-3">
                                        <div class="small fw-semibold ek-heading">Tahun Ajaran</div>
                                        <div class="small">{{ $row['tahun_ajaran'] ?? '—' }}</div>
                                    </div>
                                </div>

                                @if ($isAdmin && ($row['status'] ?? null) === 'menunggu')
                                    <div class="d-flex flex-wrap justify-content-md-end gap-2 border-top mt-3 pt-3">
                                        <form
                                            method="POST"
                                            action="{{ route('pendaftaran.keputusan', ['pendaftaran' => $row['id_pendaftaran']]) }}"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="keputusan" value="disetujui">
                                            <button type="submit" class="btn btn-success btn-sm px-3 d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-check-lg" aria-hidden="true"></i>
                                                <span>Setujui</span>
                                            </button>
                                        </form>

                                        <form
                                            method="POST"
                                            action="{{ route('pendaftaran.keputusan', ['pendaftaran' => $row['id_pendaftaran']]) }}"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="keputusan" value="ditolak">
                                            <button type="submit" class="btn btn-outline-danger btn-sm px-3 d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-x-lg" aria-hidden="true"></i>
                                                <span>Tolak</span>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
