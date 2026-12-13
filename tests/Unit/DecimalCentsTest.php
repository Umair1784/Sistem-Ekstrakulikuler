<?php

namespace Tests\Unit;

use App\Support\Money\DecimalCents;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class DecimalCentsTest extends TestCase
{
    public function test_parses_and_formats_exact_decimal_strings_without_float_drift(): void
    {
        $a = DecimalCents::parsePositive('0.1');
        $b = DecimalCents::parsePositive('0.20');
        $this->assertSame(30, $a + $b);
        $this->assertSame('0.30', DecimalCents::format($a + $b));

        $max = DecimalCents::parsePositive('9999999999.99');
        $this->assertSame(999999999999, $max);
        $this->assertSame('9999999999.99', DecimalCents::format($max));
    }

    public function test_computes_status_and_remaining_cents(): void
    {
        $nominal = DecimalCents::parsePositive('75000.00');

        $this->assertSame('belum_lunas', DecimalCents::computeStatus($nominal, 0));
        $this->assertSame('75000.00', DecimalCents::format(DecimalCents::remainingCents($nominal, 0)));

        $partial = DecimalCents::parsePositive('25000.00');
        $this->assertSame('sebagian', DecimalCents::computeStatus($nominal, $partial));
        $this->assertSame('50000.00', DecimalCents::format(DecimalCents::remainingCents($nominal, $partial)));

        $this->assertSame('lunas', DecimalCents::computeStatus($nominal, $nominal));
        $this->assertSame('0.00', DecimalCents::format(DecimalCents::remainingCents($nominal, $nominal)));
    }

    public function test_rejects_zero_negative_scientific_and_over_precision_values(): void
    {
        foreach (['0', '0.00', '-100', '1e5', '1E3', '100.123', '10000000000.00', 'abc', ''] as $invalid) {
            $this->assertFalse(DecimalCents::isValidPositive($invalid), "Nilai {$invalid} harus ditolak.");
        }

        $this->expectException(InvalidArgumentException::class);
        DecimalCents::parsePositive('0.00');
    }
}
