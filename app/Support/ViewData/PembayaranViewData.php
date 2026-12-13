<?php

namespace App\Support\ViewData;

use App\Models\Pembayaran;
use App\Support\Money\DecimalCents;
use Illuminate\Support\Collection;

class PembayaranViewData
{
    /**
     * Petakan daftar Pembayaran ke array view sesuai INTEGRATION.md §4.
     *
     * @param  Collection<int, Pembayaran>  $pembayarans
     * @return list<array{
     *   id_pembayaran: string,
     *   id_tagihan: string,
     *   id_verifikator: string|null,
     *   tanggal_bayar: string|null,
     *   jumlah_bayar: string,
     *   metode_pembayaran: string,
     *   status_verifikasi: string,
     *   keterangan: string|null
     * }>
     */
    public static function rows(Collection $pembayarans): array
    {
        return $pembayarans->map(fn (Pembayaran $pembayaran): array => self::item($pembayaran))->values()->all();
    }

    /**
     * Petakan satu Pembayaran ke array view (tanpa menggeser timezone tanggal_bayar).
     *
     * @return array{
     *   id_pembayaran: string,
     *   id_tagihan: string,
     *   id_verifikator: string|null,
     *   tanggal_bayar: string|null,
     *   jumlah_bayar: string,
     *   metode_pembayaran: string,
     *   status_verifikasi: string,
     *   keterangan: string|null
     * }
     */
    public static function item(Pembayaran $pembayaran): array
    {
        $jumlahCents = DecimalCents::parseNonNegative((string) $pembayaran->jumlah_bayar);

        return [
            'id_pembayaran' => (string) $pembayaran->id_pembayaran,
            'id_tagihan' => (string) $pembayaran->id_tagihan,
            'id_verifikator' => $pembayaran->id_verifikator !== null ? (string) $pembayaran->id_verifikator : null,
            'tanggal_bayar' => $pembayaran->tanggal_bayar !== null
                ? $pembayaran->tanggal_bayar->format('Y-m-d H:i:s')
                : null,
            'jumlah_bayar' => DecimalCents::format($jumlahCents),
            'metode_pembayaran' => (string) $pembayaran->metode_pembayaran,
            'status_verifikasi' => (string) $pembayaran->status_verifikasi,
            'keterangan' => $pembayaran->keterangan !== null && $pembayaran->keterangan !== ''
                ? (string) $pembayaran->keterangan
                : null,
        ];
    }

    /**
     * Opsi metode pembayaran untuk form catat pembayaran Admin.
     *
     * @return array{metode_pembayaran?: list<array{value: string, label: string}>}
     */
    public static function options(bool $canRecord): array
    {
        if (! $canRecord) {
            return [];
        }

        $metodeOptions = collect((array) config('ekskulku.metode_pembayaran', ['tunai', 'transfer']))
            ->map(fn (string $metode): array => [
                'value' => $metode,
                'label' => ucfirst($metode),
            ])
            ->values()
            ->all();

        return [
            'metode_pembayaran' => $metodeOptions,
        ];
    }
}
