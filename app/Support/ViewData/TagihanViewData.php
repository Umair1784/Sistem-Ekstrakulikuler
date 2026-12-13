<?php

namespace App\Support\ViewData;

use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Tagihan;
use App\Support\Money\DecimalCents;
use Illuminate\Support\Collection;

class TagihanViewData
{
    /**
     * Petakan daftar Tagihan ke bentuk array view sesuai INTEGRATION.md §4.
     *
     * @param  Collection<int, Tagihan>  $tagihans
     * @return list<array{
     *   id_tagihan: string,
     *   id_pendaftaran: string,
     *   nama_siswa: string,
     *   nama_ekskul: string,
     *   jenis_tagihan: string,
     *   nominal: string,
     *   periode: string,
     *   tanggal_tagihan: string,
     *   jatuh_tempo: string,
     *   status_tagihan: string,
     *   total_terverifikasi: string,
     *   sisa_tagihan: string
     * }>
     */
    public static function rows(Collection $tagihans): array
    {
        return $tagihans->map(fn (Tagihan $tagihan): array => self::item($tagihan))->values()->all();
    }

    /**
     * Petakan satu Tagihan beserta perhitungan total terverifikasi dan sisa tagihan dalam sen.
     *
     * @return array{
     *   id_tagihan: string,
     *   id_pendaftaran: string,
     *   nama_siswa: string,
     *   nama_ekskul: string,
     *   jenis_tagihan: string,
     *   nominal: string,
     *   periode: string,
     *   tanggal_tagihan: string,
     *   jatuh_tempo: string,
     *   status_tagihan: string,
     *   total_terverifikasi: string,
     *   sisa_tagihan: string
     * }
     */
    public static function item(Tagihan $tagihan): array
    {
        $nominalCents = DecimalCents::parseNonNegative((string) $tagihan->nominal);

        $verifiedCents = 0;
        foreach ($tagihan->pembayaran as $pembayaran) {
            if ($pembayaran instanceof Pembayaran && $pembayaran->status_verifikasi === 'terverifikasi') {
                $verifiedCents += DecimalCents::parseNonNegative((string) $pembayaran->jumlah_bayar);
            }
        }

        $remainingCents = DecimalCents::remainingCents($nominalCents, $verifiedCents);

        return [
            'id_tagihan' => (string) $tagihan->id_tagihan,
            'id_pendaftaran' => (string) $tagihan->id_pendaftaran,
            'nama_siswa' => (string) ($tagihan->pendaftaran?->siswa?->nama ?? ''),
            'nama_ekskul' => (string) ($tagihan->pendaftaran?->ekstrakurikuler?->nama_ekskul ?? ''),
            'jenis_tagihan' => (string) $tagihan->jenis_tagihan,
            'nominal' => DecimalCents::format($nominalCents),
            'periode' => (string) $tagihan->periode,
            'tanggal_tagihan' => $tagihan->tanggal_tagihan !== null ? $tagihan->tanggal_tagihan->format('Y-m-d') : '',
            'jatuh_tempo' => $tagihan->jatuh_tempo !== null ? $tagihan->jatuh_tempo->format('Y-m-d') : '',
            'status_tagihan' => (string) $tagihan->status_tagihan,
            'total_terverifikasi' => DecimalCents::format($verifiedCents),
            'sisa_tagihan' => DecimalCents::format($remainingCents),
        ];
    }

    /**
     * Item default untuk form create tagihan.
     *
     * @return array<string, string|null>
     */
    public static function defaultItem(): array
    {
        return [
            'id_tagihan' => null,
            'id_pendaftaran' => '',
            'jenis_tagihan' => '',
            'nominal' => '',
            'periode' => '',
            'tanggal_tagihan' => now('Asia/Jakarta')->format('Y-m-d'),
            'jatuh_tempo' => '',
        ];
    }

    /**
     * Opsi form tagihan (hanya pendaftaran berstatus disetujui dan whitelist jenis_tagihan).
     *
     * @return array{
     *   id_pendaftaran: list<array{value: string, label: string}>,
     *   jenis_tagihan: list<array{value: string, label: string}>
     * }
     */
    public static function options(): array
    {
        $pendaftaranOptions = Pendaftaran::query()
            ->with(['siswa', 'ekstrakurikuler'])
            ->where('status', 'disetujui')
            ->orderBy('id_pendaftaran')
            ->get()
            ->map(function (Pendaftaran $pendaftaran): array {
                $siswa = $pendaftaran->siswa?->nama ?? 'Siswa';
                $ekskul = $pendaftaran->ekstrakurikuler?->nama_ekskul ?? 'Ekskul';

                return [
                    'value' => (string) $pendaftaran->id_pendaftaran,
                    'label' => "{$siswa} — {$ekskul} ({$pendaftaran->tahun_ajaran})",
                ];
            })
            ->values()
            ->all();

        $jenisOptions = collect((array) config('ekskulku.jenis_tagihan', ['iuran', 'perlengkapan', 'kegiatan']))
            ->map(fn (string $jenis): array => [
                'value' => $jenis,
                'label' => ucfirst($jenis),
            ])
            ->values()
            ->all();

        return [
            'id_pendaftaran' => $pendaftaranOptions,
            'jenis_tagihan' => $jenisOptions,
        ];
    }
}
