<?php

namespace App\Services;

use App\Models\Ekstrakurikuler;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Prestasi;
use App\Models\Tagihan;
use App\Models\User;
use App\Support\ViewData\RekapViewData;

class ReportService
{
    public const ALLOWED_TYPES = ['anggota', 'kehadiran', 'prestasi', 'tagihan', 'pembayaran'];

    public const PEMBINA_ALLOWED_TYPES = ['anggota', 'kehadiran', 'prestasi'];

    /**
     * Daftar ID ekstrakurikuler yang dimiliki pembina.
     *
     * @return list<int>
     */
    public function ownedEkskulIdsFor(User $user): array
    {
        $pembina = $user->pembina;
        if ($pembina === null) {
            return [];
        }

        return Ekstrakurikuler::query()
            ->where('id_pembina', $pembina->id_pembina)
            ->orderBy('id_ekskul')
            ->pluck('id_ekskul')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Hitung rows rekap dinamis sesuai jenis dan scope otorisasi.
     *
     * @return list<array<string, mixed>>
     */
    public function generate(User $user, string $jenis, ?int $filterEkskulId, string $tahunAjaran): array
    {
        $scopedEkskulIds = $this->resolveScopedEkskulIds($user, $filterEkskulId);

        return match ($jenis) {
            'anggota' => $this->rekapAnggota($scopedEkskulIds, $tahunAjaran),
            'kehadiran' => $this->rekapKehadiran($scopedEkskulIds, $tahunAjaran),
            'prestasi' => $this->rekapPrestasi($scopedEkskulIds),
            'tagihan' => $this->rekapTagihan($scopedEkskulIds, $tahunAjaran),
            'pembayaran' => $this->rekapPembayaran($scopedEkskulIds, $tahunAjaran),
            default => [],
        };
    }

    /**
     * @return list<int>|null
     */
    private function resolveScopedEkskulIds(User $user, ?int $filterEkskulId): ?array
    {
        if ($user->role === 'pembina') {
            $owned = $this->ownedEkskulIdsFor($user);
            if ($filterEkskulId !== null) {
                return in_array($filterEkskulId, $owned, true) ? [$filterEkskulId] : [];
            }

            return $owned;
        }

        return $filterEkskulId !== null ? [$filterEkskulId] : null;
    }

    /**
     * @param  list<int>|null  $scopedEkskulIds
     * @return list<array<string, mixed>>
     */
    private function rekapAnggota(?array $scopedEkskulIds, string $tahunAjaran): array
    {
        if ($scopedEkskulIds === []) {
            return [];
        }

        $items = Pendaftaran::query()
            ->with(['siswa', 'ekstrakurikuler'])
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('status', 'disetujui')
            ->when($scopedEkskulIds !== null, fn ($q) => $q->whereIn('id_ekskul', $scopedEkskulIds))
            ->orderBy('id_pendaftaran')
            ->get();

        return RekapViewData::anggotaRows($items);
    }

    /**
     * @param  list<int>|null  $scopedEkskulIds
     * @return list<array<string, mixed>>
     */
    private function rekapKehadiran(?array $scopedEkskulIds, string $tahunAjaran): array
    {
        if ($scopedEkskulIds === []) {
            return [];
        }

        $items = Pendaftaran::query()
            ->with(['siswa', 'ekstrakurikuler', 'absensi'])
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('status', 'disetujui')
            ->when($scopedEkskulIds !== null, fn ($q) => $q->whereIn('id_ekskul', $scopedEkskulIds))
            ->orderBy('id_pendaftaran')
            ->get();

        return RekapViewData::kehadiranRows($items);
    }

    /**
     * Untuk Admin tanpa filter, prestasi pada lomba dengan id_ekskul = NULL tetap tampil.
     *
     * @param  list<int>|null  $scopedEkskulIds
     * @return list<array<string, mixed>>
     */
    private function rekapPrestasi(?array $scopedEkskulIds): array
    {
        if ($scopedEkskulIds === []) {
            return [];
        }

        $items = Prestasi::query()
            ->with(['siswa', 'lomba.ekstrakurikuler'])
            ->when(
                $scopedEkskulIds !== null,
                fn ($q) => $q->whereHas('lomba', fn ($lombaQuery) => $lombaQuery->whereIn('id_ekskul', $scopedEkskulIds))
            )
            ->orderByDesc('id_prestasi')
            ->get();

        return RekapViewData::prestasiRows($items);
    }

    /**
     * @param  list<int>|null  $scopedEkskulIds
     * @return list<array<string, mixed>>
     */
    private function rekapTagihan(?array $scopedEkskulIds, string $tahunAjaran): array
    {
        if ($scopedEkskulIds === []) {
            return [];
        }

        $items = Tagihan::query()
            ->with(['pendaftaran.siswa', 'pendaftaran.ekstrakurikuler', 'pembayaran'])
            ->whereHas('pendaftaran', function ($q) use ($tahunAjaran, $scopedEkskulIds): void {
                $q->where('tahun_ajaran', $tahunAjaran);
                if ($scopedEkskulIds !== null) {
                    $q->whereIn('id_ekskul', $scopedEkskulIds);
                }
            })
            ->orderByDesc('tanggal_tagihan')
            ->orderByDesc('id_tagihan')
            ->get();

        return RekapViewData::tagihanRows($items);
    }

    /**
     * @param  list<int>|null  $scopedEkskulIds
     * @return list<array<string, mixed>>
     */
    private function rekapPembayaran(?array $scopedEkskulIds, string $tahunAjaran): array
    {
        if ($scopedEkskulIds === []) {
            return [];
        }

        $items = Pembayaran::query()
            ->with(['tagihan.pendaftaran.siswa', 'tagihan.pendaftaran.ekstrakurikuler'])
            ->whereHas('tagihan.pendaftaran', function ($q) use ($tahunAjaran, $scopedEkskulIds): void {
                $q->where('tahun_ajaran', $tahunAjaran);
                if ($scopedEkskulIds !== null) {
                    $q->whereIn('id_ekskul', $scopedEkskulIds);
                }
            })
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id_pembayaran')
            ->get();

        return RekapViewData::pembayaranRows($items);
    }
}
