<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Ekstrakurikuler;
use App\Models\Jadwal;
use App\Models\Pendaftaran;
use App\Models\Prestasi;
use App\Models\Tagihan;
use App\Models\User;

class DashboardService
{
    /**
     * Hitung ringkasan 6 metrik dashboard sesuai kontrak INTEGRATION.md §2 & §4.
     *
     * @return array{
     *   anggota: int|null,
     *   pendaftaran_menunggu: int|null,
     *   jadwal: int|null,
     *   absensi: int|null,
     *   prestasi: int|null,
     *   tagihan_belum_lunas: int|null
     * }
     */
    public function summaryFor(User $user, ?string $activeChildId = null): array
    {
        $tahunAjaran = (string) config('ekskulku.tahun_ajaran', '2026/2027');

        return match ($user->role) {
            'admin' => $this->summaryForAdmin($tahunAjaran),
            'pembina' => $this->summaryForPembina($user, $tahunAjaran),
            'siswa' => $this->summaryForStudent($user->siswa?->id_siswa, $tahunAjaran),
            'orang_tua' => $this->summaryForParent($user, $activeChildId, $tahunAjaran),
            default => [
                'anggota' => 0,
                'pendaftaran_menunggu' => 0,
                'jadwal' => 0,
                'absensi' => 0,
                'prestasi' => 0,
                'tagihan_belum_lunas' => 0,
            ],
        };
    }

    /**
     * @return array{
     *   anggota: int,
     *   pendaftaran_menunggu: int,
     *   jadwal: int,
     *   absensi: int,
     *   prestasi: int,
     *   tagihan_belum_lunas: int
     * }
     */
    private function summaryForAdmin(string $tahunAjaran): array
    {
        return [
            'anggota' => Pendaftaran::query()
                ->where('tahun_ajaran', $tahunAjaran)
                ->where('status', 'disetujui')
                ->count(),
            'pendaftaran_menunggu' => Pendaftaran::query()
                ->where('tahun_ajaran', $tahunAjaran)
                ->where('status', 'menunggu')
                ->count(),
            'jadwal' => Jadwal::query()->count(),
            'absensi' => Absensi::query()
                ->whereHas('pendaftaran', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
                ->count(),
            'prestasi' => Prestasi::query()->count(),
            'tagihan_belum_lunas' => Tagihan::query()
                ->whereIn('status_tagihan', ['belum_lunas', 'sebagian'])
                ->whereHas('pendaftaran', fn ($q) => $q->where('tahun_ajaran', $tahunAjaran))
                ->count(),
        ];
    }

    /**
     * Pembina tidak menerima metrik persetujuan pendaftaran maupun tagihan (null).
     *
     * @return array{
     *   anggota: int,
     *   pendaftaran_menunggu: null,
     *   jadwal: int,
     *   absensi: int,
     *   prestasi: int,
     *   tagihan_belum_lunas: null
     * }
     */
    private function summaryForPembina(User $user, string $tahunAjaran): array
    {
        $pembina = $user->pembina;
        $ownedEkskulIds = $pembina !== null
            ? Ekstrakurikuler::query()->where('id_pembina', $pembina->id_pembina)->pluck('id_ekskul')->all()
            : [];

        if ($ownedEkskulIds === []) {
            return [
                'anggota' => 0,
                'pendaftaran_menunggu' => null,
                'jadwal' => 0,
                'absensi' => 0,
                'prestasi' => 0,
                'tagihan_belum_lunas' => null,
            ];
        }

        return [
            'anggota' => Pendaftaran::query()
                ->whereIn('id_ekskul', $ownedEkskulIds)
                ->where('tahun_ajaran', $tahunAjaran)
                ->where('status', 'disetujui')
                ->count(),
            'pendaftaran_menunggu' => null,
            'jadwal' => Jadwal::query()
                ->whereIn('id_ekskul', $ownedEkskulIds)
                ->count(),
            'absensi' => Absensi::query()
                ->whereHas('pendaftaran', fn ($q) => $q->whereIn('id_ekskul', $ownedEkskulIds)->where('tahun_ajaran', $tahunAjaran))
                ->count(),
            'prestasi' => Prestasi::query()
                ->whereHas('lomba', fn ($q) => $q->whereIn('id_ekskul', $ownedEkskulIds))
                ->count(),
            'tagihan_belum_lunas' => null,
        ];
    }

    /**
     * @return array{
     *   anggota: int,
     *   pendaftaran_menunggu: int,
     *   jadwal: int,
     *   absensi: int,
     *   prestasi: int,
     *   tagihan_belum_lunas: int
     * }
     */
    private function summaryForParent(User $user, ?string $activeChildId, string $tahunAjaran): array
    {
        if ($activeChildId === null || $activeChildId === '') {
            return $this->summaryForStudent(null, $tahunAjaran);
        }

        $orangTua = $user->orangTua;
        if ($orangTua === null) {
            return $this->summaryForStudent(null, $tahunAjaran);
        }

        $ownsChild = $orangTua->siswa()
            ->where('id_siswa', (int) $activeChildId)
            ->exists();

        return $this->summaryForStudent($ownsChild ? (int) $activeChildId : null, $tahunAjaran);
    }

    /**
     * @return array{
     *   anggota: int,
     *   pendaftaran_menunggu: int,
     *   jadwal: int,
     *   absensi: int,
     *   prestasi: int,
     *   tagihan_belum_lunas: int
     * }
     */
    private function summaryForStudent(?int $idSiswa, string $tahunAjaran): array
    {
        if ($idSiswa === null) {
            return [
                'anggota' => 0,
                'pendaftaran_menunggu' => 0,
                'jadwal' => 0,
                'absensi' => 0,
                'prestasi' => 0,
                'tagihan_belum_lunas' => 0,
            ];
        }

        return [
            'anggota' => Pendaftaran::query()
                ->where('id_siswa', $idSiswa)
                ->where('tahun_ajaran', $tahunAjaran)
                ->where('status', 'disetujui')
                ->count(),
            'pendaftaran_menunggu' => Pendaftaran::query()
                ->where('id_siswa', $idSiswa)
                ->where('tahun_ajaran', $tahunAjaran)
                ->where('status', 'menunggu')
                ->count(),
            'jadwal' => Jadwal::query()
                ->whereHas('ekstrakurikuler.pendaftaran', function ($q) use ($idSiswa, $tahunAjaran): void {
                    $q->where('id_siswa', $idSiswa)
                        ->where('tahun_ajaran', $tahunAjaran)
                        ->where('status', 'disetujui');
                })
                ->count(),
            'absensi' => Absensi::query()
                ->whereHas('pendaftaran', fn ($q) => $q->where('id_siswa', $idSiswa)->where('tahun_ajaran', $tahunAjaran))
                ->count(),
            'prestasi' => Prestasi::query()
                ->where('id_siswa', $idSiswa)
                ->count(),
            'tagihan_belum_lunas' => Tagihan::query()
                ->whereIn('status_tagihan', ['belum_lunas', 'sebagian'])
                ->whereHas('pendaftaran', fn ($q) => $q->where('id_siswa', $idSiswa)->where('tahun_ajaran', $tahunAjaran))
                ->count(),
        ];
    }
}
