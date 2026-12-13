@extends('layouts.app')

@section('title', ($item['id_user'] ? 'Edit Akun' : 'Tambah Akun') . ' — EkskulKu')

@section('content')
    @php
        $isEdit = $item['id_user'] !== null;
        $currentRole = (string) old('role', $item['role'] ?? 'siswa');
        $profil = $item['profil'] ?? [];
        $roleLabels = [
            'admin' => 'Admin',
            'pembina' => 'Pembina',
            'siswa' => 'Siswa',
            'orang_tua' => 'Orang Tua',
        ];
    @endphp

    <x-page-header
        :title="$isEdit ? 'Edit Akun — ' . $item['nama'] : 'Tambah Akun Baru'"
        :subtitle="$isEdit ? 'Perbarui identitas, status aktif, kata sandi opsional, dan profil pengguna' : 'Buat akun baru beserta profil sesuai role dalam satu transaksi'"
        :back-url="route('akun.index')"
        back-label="Kembali ke Daftar Akun"
    />

    <form
        method="POST"
        action="{{ $isEdit ? route('akun.update', ['user' => $item['id_user']]) : route('akun.store') }}"
    >
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <div class="row g-3 align-items-stretch">
            {{-- Kolom Kiri: Informasi Akun & Kata Sandi --}}
            <div class="col-12 col-lg-6">
                <div class="ek-card h-100 d-flex flex-column">
                    <div class="ek-card-header d-flex align-items-center justify-content-between">
                        <h2 class="ek-form-section-title">
                            <i class="bi bi-person-badge me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                            Informasi Akun &amp; Keamanan
                        </h2>
                        @if ($isEdit)
                            <x-badge :status="$item['role']" />
                        @endif
                    </div>

                    <div class="p-3 flex-grow-1">
                        <div class="mb-2">
                            <label for="nama" class="form-label small fw-semibold ek-heading mb-1">
                                Nama Lengkap <span class="text-danger">*</span>
                            </label>
                            <input
                                id="nama"
                                type="text"
                                name="nama"
                                maxlength="100"
                                value="{{ old('nama', $item['nama']) }}"
                                class="form-control form-control-sm @error('nama') is-invalid @enderror"
                                placeholder="Masukkan nama lengkap"
                                required
                            >
                            <x-field-error field="nama" />
                        </div>

                        <div class="mb-2">
                            <label for="email" class="form-label small fw-semibold ek-heading mb-1">
                                Alamat Email <span class="text-danger">*</span>
                            </label>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                maxlength="100"
                                value="{{ old('email', $item['email']) }}"
                                class="form-control form-control-sm @error('email') is-invalid @enderror"
                                placeholder="nama@sekolah.sch.id"
                                required
                            >
                            <x-field-error field="email" />
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-12 col-sm-6">
                                <label for="{{ $isEdit ? 'role_display' : 'role' }}" class="form-label small fw-semibold ek-heading mb-1">
                                    Role <span class="text-danger">*</span>
                                </label>
                                @if ($isEdit)
                                    <input
                                        id="role_display"
                                        type="text"
                                        class="form-control form-control-sm bg-light"
                                        value="{{ $roleLabels[$item['role']] ?? ucwords(str_replace('_', ' ', $item['role'])) }}"
                                        disabled
                                    >
                                    <input type="hidden" name="role" value="{{ $item['role'] }}">
                                    <div class="form-text" style="font-size: 0.72rem;">
                                        Role dikunci setelah akun dibuat.
                                    </div>
                                @else
                                    <select
                                        id="role"
                                        name="role"
                                        class="form-select form-select-sm @error('role') is-invalid @enderror"
                                        data-ek-role-select
                                        required
                                    >
                                        @foreach ($options['role'] as $opt)
                                            <option value="{{ $opt['value'] }}" @selected($currentRole === $opt['value'])>
                                                {{ $opt['label'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                                <x-field-error field="role" />
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="status_akun" class="form-label small fw-semibold ek-heading mb-1">
                                    Status Akun <span class="text-danger">*</span>
                                </label>
                                <select
                                    id="status_akun"
                                    name="status_akun"
                                    class="form-select form-select-sm @error('status_akun') is-invalid @enderror"
                                    required
                                >
                                    @foreach ($options['status_akun'] as $opt)
                                        <option value="{{ $opt['value'] }}" @selected(old('status_akun', $item['status_akun']) === $opt['value'])>
                                            {{ $opt['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-field-error field="status_akun" />
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-12 col-sm-6">
                                <label for="password" class="form-label small fw-semibold ek-heading mb-1">
                                    Kata Sandi
                                    @if (!$isEdit)
                                        <span class="text-danger">*</span>
                                    @else
                                        <span class="fw-normal text-muted">(opsional)</span>
                                    @endif
                                </label>
                                <div class="input-group input-group-sm has-validation ek-input-group-icon">
                                    <input
                                        id="password"
                                        type="password"
                                        name="password"
                                        class="form-control @error('password') is-invalid @enderror"
                                        placeholder="{{ $isEdit ? 'Kosongkan jika tetap' : 'Minimal 8 karakter' }}"
                                        autocomplete="new-password"
                                        {{ $isEdit ? '' : 'required' }}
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
                                </div>
                                <x-field-error field="password" />
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="password_confirmation" class="form-label small fw-semibold ek-heading mb-1">
                                    Konfirmasi Sandi
                                    @if (!$isEdit)
                                        <span class="text-danger">*</span>
                                    @endif
                                </label>
                                <div class="input-group input-group-sm has-validation ek-input-group-icon">
                                    <input
                                        id="password_confirmation"
                                        type="password"
                                        name="password_confirmation"
                                        class="form-control @error('password_confirmation') is-invalid @enderror"
                                        placeholder="Ulangi kata sandi"
                                        autocomplete="new-password"
                                        {{ $isEdit ? '' : 'required' }}
                                    >
                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary"
                                        data-ek-password-toggle="password_confirmation"
                                        aria-label="Tampilkan konfirmasi kata sandi"
                                        aria-pressed="false"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <x-field-error field="password_confirmation" />
                            </div>
                        </div>
                        <div class="form-text mt-1" style="font-size: 0.73rem;">
                            {{ $isEdit
                                ? 'Kosongkan kedua kolom sandi jika tidak ingin mengganti kata sandi pengguna.'
                                : 'Gunakan minimal 8 karakter untuk kata sandi awal akun.' }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Data Profil Dinamis Sesuai Role --}}
            <div class="col-12 col-lg-6">
                <div
                    id="ekAccountProfilePanel"
                    class="ek-card h-100 d-flex flex-column"
                    data-current-role="{{ $currentRole }}"
                >
                    <div class="ek-card-header d-flex align-items-center justify-content-between">
                        <h2 class="ek-form-section-title">
                            <i class="bi bi-card-list me-1" style="color: var(--ek-azure-crest);" aria-hidden="true"></i>
                            Data Profil Role
                        </h2>
                        <span id="ekProfileRoleHint" class="small fw-semibold" style="color: var(--ek-text-muted); font-size: 0.75rem;">
                            {{ $roleLabels[$currentRole] ?? ucfirst($currentRole) }}
                        </span>
                    </div>

                    <div class="p-3 flex-grow-1">
                        {{-- Grup Profil: Admin --}}
                        <div
                            data-ek-profile-role="admin"
                            class="{{ $currentRole === 'admin' ? '' : 'd-none' }}"
                        >
                            <x-alert type="info" :dismissible="false" class="mb-0">
                                Role <strong>Admin</strong> tidak memerlukan data profil tambahan. Nama dan email akun digunakan langsung sebagai identitas pengelola sistem.
                            </x-alert>
                        </div>

                        {{-- Grup Profil: Siswa --}}
                        <div
                            data-ek-profile-role="siswa"
                            class="{{ $currentRole === 'siswa' ? '' : 'd-none' }}"
                        >
                            @if (empty($options['id_orangtua']))
                                <x-alert type="warning" :dismissible="false" class="mb-2">
                                    Belum ada data <strong>Orang Tua</strong>. Buat akun dengan role Orang Tua terlebih dahulu sebelum mendaftarkan Siswa.
                                </x-alert>
                            @endif

                            <div class="row g-2 mb-2">
                                <div class="col-12 col-sm-6">
                                    <label for="profil_nisn" class="form-label small fw-semibold ek-heading mb-1">
                                        NISN <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        id="profil_nisn"
                                        type="text"
                                        name="profil[nisn]"
                                        inputmode="numeric"
                                        maxlength="10"
                                        pattern="[0-9]{10}"
                                        value="{{ old('profil.nisn', $profil['nisn'] ?? '') }}"
                                        class="form-control form-control-sm @error('profil.nisn') is-invalid @enderror"
                                        placeholder="Contoh: 0000000001"
                                        required
                                        @disabled($currentRole !== 'siswa')
                                    >
                                    <div class="form-text" style="font-size: 0.71rem;">
                                        Tepat 10 digit angka (nol di depan tetap terjaga).
                                    </div>
                                    <x-field-error field="profil.nisn" />
                                </div>

                                <div class="col-12 col-sm-6">
                                    <label for="profil_kelas" class="form-label small fw-semibold ek-heading mb-1">
                                        Kelas <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        id="profil_kelas"
                                        type="text"
                                        name="profil[kelas]"
                                        maxlength="20"
                                        value="{{ old('profil.kelas', $profil['kelas'] ?? '') }}"
                                        class="form-control form-control-sm @error('profil.kelas') is-invalid @enderror"
                                        placeholder="Contoh: VII-A / X"
                                        required
                                        @disabled($currentRole !== 'siswa')
                                    >
                                    <x-field-error field="profil.kelas" />
                                </div>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-12 col-sm-6">
                                    <label for="profil_jenis_kelamin" class="form-label small fw-semibold ek-heading mb-1">
                                        Jenis Kelamin <span class="text-danger">*</span>
                                    </label>
                                    <select
                                        id="profil_jenis_kelamin"
                                        name="profil[jenis_kelamin]"
                                        class="form-select form-select-sm @error('profil.jenis_kelamin') is-invalid @enderror"
                                        required
                                        @disabled($currentRole !== 'siswa')
                                    >
                                        <option value="">-- Pilih --</option>
                                        @foreach ($options['jenis_kelamin'] as $opt)
                                            <option value="{{ $opt['value'] }}" @selected(old('profil.jenis_kelamin', $profil['jenis_kelamin'] ?? '') === $opt['value'])>
                                                {{ $opt['label'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-field-error field="profil.jenis_kelamin" />
                                </div>

                                <div class="col-12 col-sm-6">
                                    <label for="profil_id_orangtua" class="form-label small fw-semibold ek-heading mb-1">
                                        Orang Tua / Wali <span class="text-danger">*</span>
                                    </label>
                                    <select
                                        id="profil_id_orangtua"
                                        name="profil[id_orangtua]"
                                        class="form-select form-select-sm @error('profil.id_orangtua') is-invalid @enderror"
                                        required
                                        @disabled($currentRole !== 'siswa')
                                    >
                                        <option value="">-- Pilih Orang Tua --</option>
                                        @foreach ($options['id_orangtua'] as $opt)
                                            <option value="{{ $opt['value'] }}" @selected((string) old('profil.id_orangtua', $profil['id_orangtua'] ?? '') === $opt['value'])>
                                                {{ $opt['label'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-field-error field="profil.id_orangtua" />
                                </div>
                            </div>

                            <div class="mb-2">
                                <label for="profil_siswa_nomor_hp" class="form-label small fw-semibold ek-heading mb-1">
                                    Nomor HP <span class="fw-normal text-muted">(opsional)</span>
                                </label>
                                <input
                                    id="profil_siswa_nomor_hp"
                                    type="text"
                                    name="profil[nomor_hp]"
                                    maxlength="15"
                                    value="{{ old('profil.nomor_hp', $profil['nomor_hp'] ?? '') }}"
                                    class="form-control form-control-sm @error('profil.nomor_hp') is-invalid @enderror"
                                    placeholder="081234567890 atau +6281234567890"
                                    @disabled($currentRole !== 'siswa')
                                >
                                <x-field-error field="profil.nomor_hp" />
                            </div>

                            <div>
                                <label for="profil_siswa_alamat" class="form-label small fw-semibold ek-heading mb-1">
                                    Alamat <span class="fw-normal text-muted">(opsional)</span>
                                </label>
                                <textarea
                                    id="profil_siswa_alamat"
                                    name="profil[alamat]"
                                    rows="2"
                                    class="form-control form-control-sm @error('profil.alamat') is-invalid @enderror"
                                    placeholder="Alamat tempat tinggal siswa"
                                    @disabled($currentRole !== 'siswa')
                                >{{ old('profil.alamat', $profil['alamat'] ?? '') }}</textarea>
                                <x-field-error field="profil.alamat" />
                            </div>
                        </div>

                        {{-- Grup Profil: Pembina --}}
                        <div
                            data-ek-profile-role="pembina"
                            class="{{ $currentRole === 'pembina' ? '' : 'd-none' }}"
                        >
                            <div class="mb-2">
                                <label for="profil_pembina_nomor_hp" class="form-label small fw-semibold ek-heading mb-1">
                                    Nomor HP Pembina <span class="fw-normal text-muted">(opsional)</span>
                                </label>
                                <input
                                    id="profil_pembina_nomor_hp"
                                    type="text"
                                    name="profil[nomor_hp]"
                                    maxlength="15"
                                    value="{{ old('profil.nomor_hp', $profil['nomor_hp'] ?? '') }}"
                                    class="form-control form-control-sm @error('profil.nomor_hp') is-invalid @enderror"
                                    placeholder="081234567890 atau +6281234567890"
                                    @disabled($currentRole !== 'pembina')
                                >
                                <div class="form-text" style="font-size: 0.72rem;">
                                    Format 8–15 digit (opsional diawali tanda +).
                                </div>
                                <x-field-error field="profil.nomor_hp" />
                            </div>

                            <x-alert type="info" :dismissible="false" class="mb-0">
                                Nama dan email pada profil Pembina disinkronkan otomatis dari informasi akun di sebelah kiri.
                            </x-alert>
                        </div>

                        {{-- Grup Profil: Orang Tua --}}
                        <div
                            data-ek-profile-role="orang_tua"
                            class="{{ $currentRole === 'orang_tua' ? '' : 'd-none' }}"
                        >
                            <div class="mb-2">
                                <label for="profil_ortu_nomor_hp" class="form-label small fw-semibold ek-heading mb-1">
                                    Nomor HP Orang Tua <span class="fw-normal text-muted">(opsional)</span>
                                </label>
                                <input
                                    id="profil_ortu_nomor_hp"
                                    type="text"
                                    name="profil[nomor_hp]"
                                    maxlength="15"
                                    value="{{ old('profil.nomor_hp', $profil['nomor_hp'] ?? '') }}"
                                    class="form-control form-control-sm @error('profil.nomor_hp') is-invalid @enderror"
                                    placeholder="081234567890 atau +6281234567890"
                                    @disabled($currentRole !== 'orang_tua')
                                >
                                <div class="form-text" style="font-size: 0.72rem;">
                                    Format 8–15 digit (opsional diawali tanda +).
                                </div>
                                <x-field-error field="profil.nomor_hp" />
                            </div>

                            <div class="mb-2">
                                <label for="profil_ortu_alamat" class="form-label small fw-semibold ek-heading mb-1">
                                    Alamat <span class="fw-normal text-muted">(opsional)</span>
                                </label>
                                <textarea
                                    id="profil_ortu_alamat"
                                    name="profil[alamat]"
                                    rows="2"
                                    class="form-control form-control-sm @error('profil.alamat') is-invalid @enderror"
                                    placeholder="Alamat tempat tinggal orang tua / wali"
                                    @disabled($currentRole !== 'orang_tua')
                                >{{ old('profil.alamat', $profil['alamat'] ?? '') }}</textarea>
                                <x-field-error field="profil.alamat" />
                            </div>

                            <x-alert type="info" :dismissible="false" class="mb-0">
                                Nama Orang Tua disinkronkan otomatis dari nama akun. Setelah akun disimpan, Anda dapat menautkannya saat membuat akun Siswa.
                            </x-alert>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Baris Tombol Simpan --}}
        <div class="ek-card mt-3 p-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
            <span class="small" style="color: var(--ek-text-muted); font-size: 0.78rem;">
                <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
                Akun dan data profil disimpan secara atomik dalam satu transaksi.
            </span>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('akun.index') }}" class="btn btn-outline-secondary btn-sm px-3">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary btn-sm px-4 d-inline-flex align-items-center gap-1">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span>{{ $isEdit ? 'Simpan Perubahan' : 'Buat Akun' }}</span>
                </button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const panel = document.getElementById('ekAccountProfilePanel');
    const roleSelect = document.querySelector('[data-ek-role-select]');
    const roleHint = document.getElementById('ekProfileRoleHint');
    if (!panel) {
        return;
    }

    const roleLabels = {
        admin: 'Admin',
        pembina: 'Pembina',
        siswa: 'Siswa',
        orang_tua: 'Orang Tua',
    };

    const groups = Array.from(panel.querySelectorAll('[data-ek-profile-role]'));

    const syncProfileGroups = (activeRole) => {
        groups.forEach((group) => {
            const isMatch = group.getAttribute('data-ek-profile-role') === activeRole;
            group.classList.toggle('d-none', !isMatch);

            const controls = group.querySelectorAll('input, select, textarea');
            controls.forEach((ctrl) => {
                ctrl.disabled = !isMatch;
            });
        });

        if (roleHint) {
            roleHint.textContent = roleLabels[activeRole] || activeRole;
        }
    };

    const initialRole = roleSelect ? roleSelect.value : (panel.dataset.currentRole || 'siswa');
    syncProfileGroups(initialRole);

    if (roleSelect) {
        roleSelect.addEventListener('change', () => {
            syncProfileGroups(roleSelect.value);
        });
    }
});
</script>
@endpush
