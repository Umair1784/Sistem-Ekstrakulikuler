@extends('layouts.guest')

@section('title', 'Sign in — EkskulKu')

@section('content')
{{-- Container utama halaman login 2 kolom (full-height viewport) --}}
<div class="ek-login-shell container-fluid px-0">
    <div class="row g-0 min-vh-100">
        {{-- Panel informasi dan identitas sekolah (Kolom Kiri: Hero & Kolase) --}}
<section
    class="col-lg-6 ek-login-hero d-flex flex-column justify-content-center p-4 p-md-5"
    style="--kolase-bg: url('{{ asset('images/ekskul-kolase.webp') }}');"
>
            <div class="ek-login-hero-content">
                {{-- Logo dan nama identitas institusi sekolah --}}
                <div class="ek-brand-lockup d-flex align-items-center gap-3">
                    <img
                        src="{{ asset('images/logo-sekolah.webp') }}"
                        alt="Logo SMP Islam Terpadu Generasi Kreatif"
                        class="ek-school-logo"
                    >
                    <span class="ek-brand-divider" aria-hidden="true"></span>
                    <div>
                        <div class="ek-brand-name">SMP IT - GENERASI KREATIF</div>
                        <div class="ek-brand-subtitle">Sistem Informasi Ekstrakurikuler</div>
                    </div>
                </div>

                {{-- Ringkasan informasi sistem & tahun ajaran aktif --}}
                <div class="ek-hero-copy mt-4 mt-lg-5">
                    <span class="ek-hero-pill mb-3">
                        <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                        <span>Tahun Ajaran {{ $tahunAjaran ?? '2026/2027' }}</span>
                    </span>

                    <h1 class="ek-hero-title fw-bold text-white mb-3">
                        Pusat Informasi &amp; Administrasi Ekstrakurikuler Sekolah
                    </h1>

                    <div class="ek-hero-title-rule" aria-hidden="true"></div>

                    <p class="ek-hero-description mb-4">
                        Satu portal terpadu untuk Admin, Pembina, Siswa, dan Orang Tua dalam memantau pendaftaran, jadwal mingguan, kehadiran, tagihan, hingga prestasi ekstrakurikuler di sekolah.
                    </p>

                    {{-- Highlight 2 fitur utama portal (Jadwal/Absensi & Prestasi/Keuangan) --}}
                    <div class="row g-3 mt-1">
                        <div class="col-12 col-sm-6">
                            <div class="ek-hero-feature p-3 h-100 d-flex align-items-start gap-3">
                                <span class="ek-hero-feature-icon" aria-hidden="true">
                                    <i class="bi bi-calendar-check fs-5"></i>
                                </span>
                                <div>
                                    <div class="fw-semibold text-white small mb-1">Jadwal &amp; Absensi</div>
                                    <div class="text-white-50" style="font-size: 0.8rem;">
                                        Pantau jadwal latihan mingguan dan status kehadiran secara akurat.
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="ek-hero-feature p-3 h-100 d-flex align-items-start gap-3">
                                <span class="ek-hero-feature-icon" aria-hidden="true">
                                    <i class="bi bi-trophy fs-5"></i>
                                </span>
                                <div>
                                    <div class="fw-semibold text-white small mb-1">Prestasi &amp; Keuangan</div>
                                    <div class="text-white-50" style="font-size: 0.8rem;">
                                        Rekap lomba, sertifikat, dan rincian tagihan iuran dalam satu akun.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Panel form sign in (Kolom Kanan: Kartu Autentikasi & Preview Login) --}}
        <section class="col-lg-6 ek-login-panel d-flex align-items-center justify-content-center p-3 p-md-4">
            <div class="ek-login-card">
                <div class="ek-login-accent-bar"></div>

                <div class="ek-login-card-body">
                    <div class="mb-3">
                        <h2 class="ek-signin-title fw-bold mb-1">Sign in</h2>
                        <p class="small mb-0" style="color: var(--ek-text-muted); font-size: 0.82rem;">
                            Gunakan alamat email dan kata sandi akun Anda untuk melanjutkan.
                        </p>
                    </div>

                    {{-- Notifikasi flash status berhasil (misalnya setelah logout) --}}
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show small" role="alert">
                            <i class="bi bi-check-circle-fill me-1"></i>
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                        </div>
                    @endif

                    {{-- Ringkasan pesan error autentikasi / validasi kredensial --}}
                    @if ($errors->any())
                        <div class="alert alert-danger small" role="alert">
                            <div class="d-flex align-items-start gap-2">
                                <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0"></i>
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    {{-- Form autentikasi utama (POST ke route login.store) --}}
                    <form method="POST" action="{{ route('login.store') }}" novalidate>
                        @csrf

                        {{-- Input alamat email (mempertahankan old('email') saat validasi gagal) --}}
                        <div class="mb-2">
                            <label for="email" class="form-label small fw-semibold ek-heading mb-1">Alamat Email</label>
                            <div class="input-group input-group-sm has-validation ek-input-group-icon">
                                <span class="input-group-text" aria-hidden="true">
                                    <i class="bi bi-envelope"></i>
                                </span>
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    class="form-control @error('email') is-invalid @enderror"
                                    placeholder="nama@sekolah.sch.id"
                                    autocomplete="email"
                                    required
                                    autofocus
                                >
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        {{-- Input kata sandi dengan tombol toggle tampil/sembunyikan password (app.js) --}}
                        <div class="mb-3">
                            <label for="password" class="form-label small fw-semibold ek-heading mb-1">Kata Sandi</label>
                            <div class="input-group input-group-sm has-validation ek-input-group-icon">
                                <span class="input-group-text" aria-hidden="true">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input
                                    id="password"
                                    type="password"
                                    name="password"
                                    class="form-control @error('password') is-invalid @enderror"
                                    placeholder="Masukkan kata sandi"
                                    autocomplete="current-password"
                                    required
                                >
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary"
                                    data-ek-password-toggle="password"
                                    aria-label="Tampilkan kata sandi"
                                    aria-pressed="false"
                                >
                                    <i class="bi bi-eye"></i>
                                </button>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-box-arrow-in-right"></i>
                            <span>Masuk</span>
                        </button>
                    </form>

                    {{-- Informasi kebijakan pengelolaan akun oleh Admin sekolah --}}
                    <div class="mt-2 py-2 px-3 rounded-3 ek-highlight-soft" style="color: var(--ek-text-body); font-size: 0.76rem;">
                        <i class="bi bi-info-circle-fill me-1" style="color: var(--ek-deep-midnight);"></i>
                        Akun pengguna dikelola oleh Admin sekolah. Hubungi Admin jika Anda belum memiliki akun atau lupa kata sandi.
                    </div>

                    {{-- Akun contoh hanya tampil pada mode mock/preview (EKSKULKU_MOCK=true) --}}
                    @if (($mode ?? 'real') === 'mock' && !empty($previewAccounts))
                        <div class="mt-3 pt-2 border-top">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="small fw-bold ek-heading" style="font-size: 0.78rem;">
                                    <i class="bi bi-lightning-charge-fill me-1" style="color: var(--ek-amber-blaze);"></i>
                                    Masuk Cepat Akun Contoh (Preview)
                                </span>
                            </div>
                            <p class="mb-2" style="font-size: 0.73rem; color: var(--ek-text-muted);">
                                Pilih akun simulasi untuk melihat tampilan setiap role tanpa menggunakan database.
                            </p>
                            {{-- Daftar tombol simulasi login 1-klik untuk 4 role (admin, pembina, siswa, orang_tua) --}}
                            <div class="row row-cols-1 row-cols-sm-2 g-2">
                                @foreach ($previewAccounts as $acc)
                                    <div class="col min-w-0">
                                        <form method="POST" action="{{ route('preview.login') }}" class="h-100">
                                            @csrf
                                            <input type="hidden" name="id_user" value="{{ $acc['id_user'] }}">
                                            <button type="submit" class="ek-preview-account-btn w-100 h-100 text-start d-flex align-items-center justify-content-between gap-2">
                                                <span class="min-w-0 flex-grow-1">
                                                    <span class="d-block fw-semibold text-truncate" style="font-size: 0.78rem;">{{ $acc['nama'] }}</span>
                                                    <span class="d-block text-truncate" style="font-size: 0.68rem; color: var(--ek-text-muted);">{{ $acc['email'] }}</span>
                                                </span>
                                                <span class="ek-role-tag flex-shrink-0">{{ str_replace('_', ' ', $acc['role']) }}</span>
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>
</div>
@endsection