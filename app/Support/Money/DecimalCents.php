<?php

namespace App\Support\Money;

use InvalidArgumentException;
use RuntimeException;

class DecimalCents
{
    public const MAX_CENTS = 999999999999; // 9999999999.99 (NUMERIC(12,2))

    /**
     * Konversi string desimal non-negatif (maks 2 desimal, batas NUMERIC(12,2)) menjadi integer sen.
     * Dilarang memakai float agar presisi tetap utuh.
     */
    public static function parseNonNegative(string|int $amount): int
    {
        if (PHP_INT_SIZE < 8) {
            throw new RuntimeException('Aritmetika sen 64-bit membutuhkan PHP 64-bit.');
        }

        $raw = is_int($amount) ? (string) $amount : trim($amount);

        if (! preg_match('/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/', $raw)) {
            throw new InvalidArgumentException('Format nominal desimal tidak valid.');
        }

        [$wholePart, $fracPart] = array_pad(explode('.', $raw, 2), 2, '');
        $fracPadded = str_pad($fracPart, 2, '0', STR_PAD_RIGHT);

        $cents = ((int) $wholePart * 100) + (int) $fracPadded;

        if ($cents > self::MAX_CENTS) {
            throw new InvalidArgumentException('Nominal melebihi batas NUMERIC(12,2).');
        }

        return $cents;
    }

    /**
     * Konversi string desimal positif (> 0) menjadi integer sen.
     */
    public static function parsePositive(string|int $amount): int
    {
        $cents = self::parseNonNegative($amount);

        if ($cents <= 0) {
            throw new InvalidArgumentException('Nominal harus lebih besar dari nol.');
        }

        return $cents;
    }

    /**
     * Cek apakah string merupakan representasi desimal positif yang valid tanpa float.
     */
    public static function isValidPositive(mixed $amount): bool
    {
        if (! is_string($amount) && ! is_int($amount)) {
            return false;
        }

        try {
            self::parsePositive($amount);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Format integer sen non-negatif menjadi string 2 desimal ('50000.00').
     */
    public static function format(int $cents): string
    {
        if ($cents < 0) {
            throw new InvalidArgumentException('Nilai sen tidak boleh negatif.');
        }

        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    /**
     * Hitung sisa tagihan (non-negatif) dalam sen.
     */
    public static function remainingCents(int $nominalCents, int $verifiedCents): int
    {
        return max(0, $nominalCents - $verifiedCents);
    }

    /**
     * Hitung status tagihan berdasarkan total pembayaran terverifikasi.
     */
    public static function computeStatus(int $nominalCents, int $verifiedCents): string
    {
        if ($verifiedCents <= 0) {
            return 'belum_lunas';
        }

        if ($verifiedCents < $nominalCents) {
            return 'sebagian';
        }

        return 'lunas';
    }
}
