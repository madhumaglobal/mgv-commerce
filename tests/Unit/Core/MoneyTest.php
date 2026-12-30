<?php

namespace Tests\Unit\Core;

use App\Core\Support\Money;
use InvalidArgumentException;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    public function test_decimal_safe_arithmetic_avoids_float_drift(): void
    {
        $sum = Money::add('0.1000', '0.2000');
        $this->assertSame('0.3000', $sum);

        $product = Money::multiply('19.9900', 3);
        $this->assertSame('59.9700', $product);

        $percent = Money::percentOf('100.0000', '7.5');
        $this->assertSame('7.5000', $percent);

        $this->assertTrue(Money::equals(Money::subtract('10.0000', '2.5000'), '7.5000'));
        $this->assertSame('2.0000', Money::min('2.0000', '5.0000'));
        $this->assertSame('5.0000', Money::max('2.0000', '5.0000'));
    }

    public function test_rejects_invalid_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::of('not-a-number');
    }

    public function test_formats_and_accepts_two_decimal_places(): void
    {
        $this->assertSame('10.50', Money::format('10.5000'));
        $this->assertSame('10.13', Money::format('10.1250'));
        $this->assertSame('0.00', Money::input('0'));
        $this->assertSame('', Money::input(null));
        $this->assertTrue(Money::accepts('12.34'));
        $this->assertFalse(Money::accepts('12.345'));
    }

    public function test_formats_money_values_inside_snapshots(): void
    {
        $formatted = Money::formatSnapshot([
            'total' => '0.0000',
            'label' => 'Tax',
            'lines' => [
                ['rate' => '10.0000', 'tax_amount' => '3.5000'],
            ],
        ]);

        $this->assertSame('0.00', $formatted['total']);
        $this->assertSame('Tax', $formatted['label']);
        $this->assertSame('10.00', $formatted['lines'][0]['rate']);
        $this->assertSame('3.50', $formatted['lines'][0]['tax_amount']);
    }
}
