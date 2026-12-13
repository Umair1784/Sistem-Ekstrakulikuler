@extends('layouts.app')

@section('title', 'Kelola Akun — EkskulKu')

@section('content')
    @php
        $rows = $rows ?? [];
        $totalCount = count($rows);
        $roleCounts = [
            'admin' => 0,
            'pembina' => 0,
            'siswa' => 0,
            'orang_tua' => 0,
        ];

        foreach ($rows as $r) {
            $rRole = $r['role'] ?? '';
            if (array_key_exists($rRole, $roleCounts)) {
                $roleCounts[$rRole]++;
            }
        }
    @endphp

    <x-page-header
        title="Kelola Akun & Profil"
        subtitle="Manajemen akun Admin, Pembina, Siswa, dan Orang Tua serta penautan data profil"
    >
        <x-slot:actions>
            <a href="{{ route('akun.create') }}" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1">
                <i class="bi bi-person-plus" aria-hidden="true"></i>
                <span>Tambah Akun</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($rows === [])
        <x-empty-state
            icon="bi-people"
            title="Belum ada data akun"
            description="Tambahkan akun pengguna pertama untuk mulai mengelola Admin, Pembina, Orang Tua, dan Siswa."
            action-label="Tambah Akun"
            :action-href="route('akun.create')"
        />
    @else
        {{-- Ringkasan singkat dan filter cepat sisi klien --}}
        <div class="ek-card mb-3">
            <div class="p-3">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-lg-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white">
                                <i class="bi bi-search text-muted" aria-hidden="true"></i>
                            </span>
                            <input
                                id="ekAkunSearch"
                                type="search"
                                class="form-control"
                                placeholder="Cari nama, email, atau NISN..."
                                aria-label="Cari nama, email, atau NISN"
                            >
                        </div>
                    </div>

                    <div class="col-6 col-sm-4 col-lg-2">
                        <select id="ekAkunFilterRole" class="form-select form-select-sm" aria-label="Filter role">
                            <option value="">Semua Role ({{ $totalCount }})</option>
                            <option value="admin">Admin ({{ $roleCounts['admin'] }})</option>
                            <option value="pembina">Pembina ({{ $roleCounts['pembina'] }})</option>
                            <option value="siswa">Siswa ({{ $roleCounts['siswa'] }})</option>
                            <option value="orang_tua">Orang Tua ({{ $roleCounts['orang_tua'] }})</option>
                        </select>
                    </div>

                    <div class="col-6 col-sm-4 col-lg-2">
                        <select id="ekAkunFilterStatus" class="form-select form-select-sm" aria-label="Filter status akun">
                            <option value="">Semua Status</option>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>

                    <div class="col-12 col-sm-4 col-lg-3 text-sm-end">
                        <span id="ekAkunCountLabel" class="small" style="color: var(--ek-text-muted);">
                            Menampilkan <strong>{{ $totalCount }}</strong> dari {{ $totalCount }} akun
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="ek-card overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover ek-table mb-0">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Ringkasan Profil</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="ekAkunTableBody">
                        @foreach ($rows as $row)
                            @php
                                $profil = $row['profil'] ?? [];
                                $nama = (string) ($row['nama'] ?? '');
                                $parts = preg_split('/\s+/', trim($nama)) ?: [];
                                $initials = '';
                                foreach (array_slice($parts, 0, 2) as $part) {
                                    $initials .= mb_strtoupper(mb_substr($part, 0, 1));
                                }
                                if ($initials === '') {
                                    $initials = 'U';
                                }

                                $searchText = mb_strtolower(trim(
                                    $nama . ' ' . ($row['email'] ?? '') . ' ' . ($profil['nisn'] ?? '') . ' ' . ($profil['kelas'] ?? '')
                                ));
                            @endphp
                            <tr
                                data-ek-akun-row
                                data-search="{{ $searchText }}"
                                data-role="{{ $row['role'] }}"
                                data-status="{{ $row['status_akun'] }}"
                            >
                                <td>
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="ek-row-avatar" aria-hidden="true">{{ $initials }}</span>
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-truncate ek-heading" style="max-width: 240px;">
                                                {{ $row['nama'] }}
                                            </div>
                                            <div class="small text-truncate" style="color: var(--ek-text-muted); font-size: 0.76rem; max-width: 240px;">
                                                {{ $row['email'] }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <x-badge :status="$row['role']" />
                                </td>
                                <td>
                                    <x-badge :status="$row['status_akun']" />
                                </td>
                                <td>
                                    @if ($row['role'] === 'siswa')
                                        <div class="small">
                                            <span class="fw-semibold">NISN:</span> {{ $profil['nisn'] ?? '—' }}
                                            <span class="text-muted mx-1">•</span>
                                            <span class="fw-semibold">Kelas:</span> {{ $profil['kelas'] ?? '—' }}
                                        </div>
                                        @if (!empty($profil['nomor_hp']))
                                            <div style="font-size: 0.75rem; color: var(--ek-text-muted);">
                                                HP: {{ $profil['nomor_hp'] }}
                                            </div>
                                        @endif
                                    @elseif ($row['role'] === 'pembina')
                                        <span class="small" style="color: var(--ek-text-muted);">
                                            {{ !empty($profil['nomor_hp']) ? 'HP: ' . $profil['nomor_hp'] : 'Tidak ada kontak' }}
                                        </span>
                                    @elseif ($row['role'] === 'orang_tua')
                                        <div class="small">
                                            {{ !empty($profil['nomor_hp']) ? 'HP: ' . $profil['nomor_hp'] : 'HP: —' }}
                                        </div>
                                        @if (!empty($profil['alamat']))
                                            <div class="text-truncate" style="font-size: 0.75rem; color: var(--ek-text-muted); max-width: 240px;">
                                                {{ $profil['alamat'] }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="small" style="color: var(--ek-text-muted);">Akses penuh sistem</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a
                                        href="{{ route('akun.edit', ['user' => $row['id_user']]) }}"
                                        class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1"
                                    >
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        <span>Edit</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach

                        <tr id="ekAkunNoMatch" class="d-none">
                            <td colspan="5" class="text-center py-4 small" style="color: var(--ek-text-muted);">
                                <i class="bi bi-search me-1" aria-hidden="true"></i>
                                Tidak ada akun yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('ekAkunSearch');
    const roleSelect = document.getElementById('ekAkunFilterRole');
    const statusSelect = document.getElementById('ekAkunFilterStatus');
    const countLabel = document.getElementById('ekAkunCountLabel');
    const noMatchRow = document.getElementById('ekAkunNoMatch');
    const rows = Array.from(document.querySelectorAll('[data-ek-akun-row]'));

    if (!searchInput || !roleSelect || !statusSelect || rows.length === 0) {
        return;
    }

    const total = rows.length;

    const applyFilter = () => {
        const query = searchInput.value.trim().toLowerCase();
        const role = roleSelect.value;
        const status = statusSelect.value;
        let visible = 0;

        rows.forEach((row) => {
            const matchSearch = query === '' || (row.dataset.search || '').includes(query);
            const matchRole = role === '' || row.dataset.role === role;
            const matchStatus = status === '' || row.dataset.status === status;
            const show = matchSearch && matchRole && matchStatus;

            row.classList.toggle('d-none', !show);
            if (show) {
                visible++;
            }
        });

        if (noMatchRow) {
            noMatchRow.classList.toggle('d-none', visible > 0);
        }

        if (countLabel) {
            countLabel.innerHTML = `Menampilkan <strong>${visible}</strong> dari ${total} akun`;
        }
    };

    searchInput.addEventListener('input', applyFilter);
    roleSelect.addEventListener('change', applyFilter);
    statusSelect.addEventListener('change', applyFilter);
});
</script>
@endpush
