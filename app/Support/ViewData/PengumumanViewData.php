<?php

namespace App\Support\ViewData;

use App\Models\Ekstrakurikuler;
use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Support\Collection;

class PengumumanViewData
{
    /**
     * Petakan daftar model Pengumuman ke bentuk array view sesuai INTEGRATION.md §4.
     *
     * @param  Collection<int, Pengumuman>  $items
     * @return list<array{
     *   id_pengumuman: string,
     *   id_ekskul: string|null,
     *   nama_ekskul: string|null,
     *   id_user: string,
     *   nama_pembuat: string,
     *   judul: string,
     *   isi: string,
     *   tanggal_dibuat: string|null
     * }>
     */
    public static function rows(Collection $items): array
    {
        return $items->map(fn (Pengumuman $pengumuman): array => self::item($pengumuman))->values()->all();
    }

    /**
     * Petakan satu model Pengumuman ke array view tanpa menggeser timezone tanggal_dibuat.
     *
     * @return array{
     *   id_pengumuman: string,
     *   id_ekskul: string|null,
     *   nama_ekskul: string|null,
     *   id_user: string,
     *   nama_pembuat: string,
     *   judul: string,
     *   isi: string,
     *   tanggal_dibuat: string|null
     * }
     */
    public static function item(Pengumuman $pengumuman): array
    {
        return [
            'id_pengumuman' => (string) $pengumuman->id_pengumuman,
            'id_ekskul' => $pengumuman->id_ekskul !== null ? (string) $pengumuman->id_ekskul : null,
            'nama_ekskul' => $pengumuman->ekstrakurikuler?->nama_ekskul !== null
                ? (string) $pengumuman->ekstrakurikuler->nama_ekskul
                : null,
            'id_user' => (string) $pengumuman->id_user,
            'nama_pembuat' => $pengumuman->user !== null ? (string) $pengumuman->user->nama : '',
            'judul' => (string) $pengumuman->judul,
            'isi' => (string) $pengumuman->isi,
            'tanggal_dibuat' => $pengumuman->tanggal_dibuat !== null
                ? $pengumuman->tanggal_dibuat->format('Y-m-d H:i:s')
                : null,
        ];
    }

    /**
     * Item default untuk form create pengumuman.
     *
     * @return array{id_pengumuman: null, id_ekskul: null, judul: string, isi: string}
     */
    public static function defaultItem(): array
    {
        return [
            'id_pengumuman' => null,
            'id_ekskul' => null,
            'judul' => '',
            'isi' => '',
        ];
    }

    /**
     * Daftar opsi ekstrakurikuler yang boleh dikelola user.
     *
     * @return array{id_ekskul: list<array{value: string, label: string}>}
     */
    public static function options(User $user): array
    {
        $query = Ekstrakurikuler::query()->orderBy('nama_ekskul');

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
