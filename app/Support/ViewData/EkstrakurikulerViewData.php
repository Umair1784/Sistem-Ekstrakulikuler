<?php

namespace App\Support\ViewData;

use App\Models\Ekstrakurikuler;
use App\Models\Pembina;
use Illuminate\Support\Collection;

class EkstrakurikulerViewData
{
    /**
     * Petakan daftar Ekstrakurikuler ke bentuk array view sesuai INTEGRATION.md §4.
     *
     * @param  Collection<int, Ekstrakurikuler>  $ekskuls
     * @return list<array{
     *   id_ekskul: string,
     *   id_pembina: string,
     *   nama_ekskul: string,
     *   nama_pembina: string,
     *   deskripsi: string|null,
     *   visi: string|null,
     *   misi: string|null
     * }>
     */
    public static function rows(Collection $ekskuls): array
    {
        return $ekskuls->map(fn (Ekstrakurikuler $ekskul): array => self::item($ekskul))->values()->all();
    }

    /**
     * Petakan satu model Ekstrakurikuler ke array view (tanpa model Eloquent mentah).
     *
     * @return array{
     *   id_ekskul: string,
     *   id_pembina: string,
     *   nama_ekskul: string,
     *   nama_pembina: string,
     *   deskripsi: string|null,
     *   visi: string|null,
     *   misi: string|null
     * }
     */
    public static function item(Ekstrakurikuler $ekskul): array
    {
        return [
            'id_ekskul' => (string) $ekskul->id_ekskul,
            'id_pembina' => (string) $ekskul->id_pembina,
            'nama_ekskul' => (string) $ekskul->nama_ekskul,
            'nama_pembina' => (string) ($ekskul->pembina?->nama_pembina ?? ''),
            'deskripsi' => self::nullableString($ekskul->deskripsi),
            'visi' => self::nullableString($ekskul->visi),
            'misi' => self::nullableString($ekskul->misi),
        ];
    }

    /**
     * Item default untuk form create ekstrakurikuler.
     *
     * @return array{
     *   id_ekskul: null,
     *   id_pembina: string,
     *   nama_ekskul: string,
     *   deskripsi: null,
     *   visi: null,
     *   misi: null
     * }
     */
    public static function defaultItem(): array
    {
        return [
            'id_ekskul' => null,
            'id_pembina' => '',
            'nama_ekskul' => '',
            'deskripsi' => null,
            'visi' => null,
            'misi' => null,
        ];
    }

    /**
     * Daftar opsi pembina untuk form ekstrakurikuler.
     *
     * @return array{id_pembina: list<array{value: string, label: string}>}
     */
    public static function options(): array
    {
        $pembinaOptions = Pembina::query()
            ->orderBy('nama_pembina')
            ->orderBy('id_pembina')
            ->get()
            ->map(fn (Pembina $pembina): array => [
                'value' => (string) $pembina->id_pembina,
                'label' => (string) $pembina->nama_pembina,
            ])
            ->values()
            ->all();

        return [
            'id_pembina' => $pembinaOptions,
        ];
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }
}
