<?php

namespace App\Support\ViewData;

use App\Models\Ekstrakurikuler;
use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Support\Collection;

class PendaftaranViewData
{
    /**
     * Petakan daftar Pendaftaran / Anggota ke array view sesuai INTEGRATION.md §4.
     *
     * @param  Collection<int, Pendaftaran>  $items
     * @return list<array{
     *   id_pendaftaran: string,
     *   id_siswa: string,
     *   nisn: string,
     *   nama_siswa: string,
     *   kelas: string,
     *   id_ekskul: string,
     *   nama_ekskul: string,
     *   tanggal_daftar: string,
     *   tahun_ajaran: string,
     *   status: string
     * }>
     */
    public static function rows(Collection $items): array
    {
        return $items->map(function (Pendaftaran $pendaftaran): array {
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
     * Opsi pilihan ekstrakurikuler untuk form pendaftaran Siswa.
     *
     * @return array{id_ekskul?: list<array{value: string, label: string}>}
     */
    public static function optionsForPendaftaran(User $user): array
    {
        if ($user->role !== 'siswa') {
            return [];
        }

        $ekskulOptions = Ekstrakurikuler::query()
            ->orderBy('nama_ekskul')
            ->orderBy('id_ekskul')
            ->get()
            ->map(fn (Ekstrakurikuler $ekskul): array => [
                'value' => (string) $ekskul->id_ekskul,
                'label' => (string) $ekskul->nama_ekskul,
            ])
            ->values()
            ->all();

        return [
            'id_ekskul' => $ekskulOptions,
        ];
    }

    /**
     * Opsi filter ekstrakurikuler terotorisasi untuk halaman anggota.
     *
     * @return array{id_ekskul?: list<array{value: string, label: string}>}
     */
    public static function optionsForAnggota(User $user): array
    {
        if (! in_array($user->role, ['admin', 'pembina'], true)) {
            return [];
        }

        $query = Ekstrakurikuler::query()
            ->orderBy('nama_ekskul')
            ->orderBy('id_ekskul');

        if ($user->role === 'pembina') {
            $pembina = $user->pembina;
            if ($pembina === null) {
                return ['id_ekskul' => []];
            }

            $query->where('id_pembina', $pembina->id_pembina);
        }

        $ekskulOptions = $query->get()
            ->map(fn (Ekstrakurikuler $ekskul): array => [
                'value' => (string) $ekskul->id_ekskul,
                'label' => (string) $ekskul->nama_ekskul,
            ])
            ->values()
            ->all();

        return [
            'id_ekskul' => $ekskulOptions,
        ];
    }
}
