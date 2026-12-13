<?php

namespace App\Support\ViewData;

use App\Models\Absensi;
use App\Models\Ekstrakurikuler;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Prestasi;
use App\Models\User;
use Illuminate\Support\Collection;

class RekapViewData
{
    /**
     * @param  Collection<int, Pendaftaran>  $pendaftarans
     * @return list<array<string, mixed>>
     */
    public static function anggotaRows(Collection $pendaftarans): array
    {
        return $pendaftarans->map(function (Pendaftaran $pendaftaran): array {
            return [
                'id_pendaftaran' => (string) $pendaftaran->id_pendaftaran,
                'id_siswa' => (string) $pendaftaran->id_siswa,
                'nisn' => (string) ($pendaftaran->siswa?->nisn ?? ''),
                'nama_siswa' => (string) ($pendaftaran->siswa?->nama ?? ''),
                'kelas' => (string) ($pendaftaran->siswa?->kelas ?? ''),
                'id_ekskul' => (string) $pendaftaran->id_ekskul,
                'nama_ekskul' => (string) ($pendaftaran->ekstrakurikuler?->nama_ekskul ?? ''),
                'tanggal_daftar' => $pendaftaran->tanggal_daftar !== null
                    ? $pendaftaran->tanggal_daftar->format('Y-m-d')
                    : '',
                'tahun_ajaran' => (string) $pendaftaran->tahun_ajaran,
                'status' => (string) $pendaftaran->status,
            ];
        })->values()->all();
    }

    /**
     * Rekap kehadiran per anggota (menunggu_verifikasi tidak dihitung, persentase null jika nol).
     *
     * @param  Collection<int, Pendaftaran>  $pendaftarans
     * @return list<array<string, mixed>>
     */
    public static function kehadiranRows(Collection $pendaftarans): array
    {
        return $pendaftarans->map(function (Pendaftaran $pendaftaran): array {
            $hadir = 0;
            $izin = 0;
            $sakit = 0;
            $alfa = 0;

            foreach ($pendaftaran->absensi as $absensi) {
                if (! $absensi instanceof Absensi) {
                    continue;
                }

                match ($absensi->status_kehadiran) {
                    'hadir' => $hadir++,
                    'izin' => $izin++,
                    'sakit' => $sakit++,
                    'alfa' => $alfa++,
                    default => null,
                };
            }

            $totalFinal = $hadir + $izin + $sakit + $alfa;
            $persentase = $totalFinal > 0 ? round(($hadir / $totalFinal) * 100, 2) : null;

            return [
                'id_siswa' => (string) $pendaftaran->id_siswa,
                'nama_siswa' => (string) ($pendaftaran->siswa?->nama ?? ''),
                'id_ekskul' => (string) $pendaftaran->id_ekskul,
                'nama_ekskul' => (string) ($pendaftaran->ekstrakurikuler?->nama_ekskul ?? ''),
                'hadir' => $hadir,
                'izin' => $izin,
                'sakit' => $sakit,
                'alfa' => $alfa,
                'total_terverifikasi' => $totalFinal,
                'persentase_hadir' => $persentase,
            ];
        })->values()->all();
    }

    /**
     * @param  Collection<int, Prestasi>  $prestasis
     * @return list<array<string, mixed>>
     */
    public static function prestasiRows(Collection $prestasis): array
    {
        return $prestasis->map(function (Prestasi $prestasi): array {
            $sertifikat = $prestasi->sertifikat;
            $keterangan = $prestasi->keterangan;

            return [
                'id_prestasi' => (string) $prestasi->id_prestasi,
                'id_siswa' => (string) $prestasi->id_siswa,
                'nama_siswa' => (string) ($prestasi->siswa?->nama ?? ''),
                'id_lomba' => (string) $prestasi->id_lomba,
                'nama_lomba' => (string) ($prestasi->lomba?->nama_lomba ?? ''),
                'juara' => (string) $prestasi->juara,
                'sertifikat' => ($sertifikat !== null && $sertifikat !== '') ? (string) $sertifikat : null,
                'keterangan' => ($keterangan !== null && $keterangan !== '') ? (string) $keterangan : null,
            ];
        })->values()->all();
    }

    /**
     * @param  Collection<int, \App\Models\Tagihan>  $tagihans
     * @return list<array<string, mixed>>
     */
    public static function tagihanRows(Collection $tagihans): array
    {
        return TagihanViewData::rows($tagihans);
    }

    /**
     * @param  Collection<int, Pembayaran>  $pembayarans
     * @return list<array<string, mixed>>
     */
    public static function pembayaranRows(Collection $pembayarans): array
    {
        return $pembayarans->map(function (Pembayaran $pembayaran): array {
            $base = PembayaranViewData::item($pembayaran);
            $pendaftaran = $pembayaran->tagihan?->pendaftaran;

            return array_merge($base, [
                'nama_siswa' => (string) ($pendaftaran?->siswa?->nama ?? ''),
                'nama_ekskul' => (string) ($pendaftaran?->ekstrakurikuler?->nama_ekskul ?? ''),
            ]);
        })->values()->all();
    }

    /**
     * Opsi filter rekap terotorisasi sesuai role.
     *
     * @return array{
     *   jenis: list<array{value: string, label: string}>,
     *   id_ekskul: list<array{value: string, label: string}>
     * }
     */
    public static function options(User $user): array
    {
        $jenis = [
            ['value' => 'anggota', 'label' => 'Anggota'],
            ['value' => 'kehadiran', 'label' => 'Kehadiran'],
            ['value' => 'prestasi', 'label' => 'Prestasi'],
        ];

        if ($user->role === 'admin') {
            $jenis[] = ['value' => 'tagihan', 'label' => 'Tagihan'];
            $jenis[] = ['value' => 'pembayaran', 'label' => 'Pembayaran'];
        }

        $ekskulQuery = Ekstrakurikuler::query()->orderBy('nama_ekskul');
        if ($user->role === 'pembina') {
            $pembina = $user->pembina;
            if ($pembina === null) {
                return [
                    'jenis' => $jenis,
                    'id_ekskul' => [],
                ];
            }
            $ekskulQuery->where('id_pembina', $pembina->id_pembina);
        }

        $ekskulOptions = $ekskulQuery->get()
            ->map(fn (Ekstrakurikuler $ekskul): array => [
                'value' => (string) $ekskul->id_ekskul,
                'label' => (string) $ekskul->nama_ekskul,
            ])
            ->values()
            ->all();

        return [
            'jenis' => $jenis,
            'id_ekskul' => $ekskulOptions,
        ];
    }
}
