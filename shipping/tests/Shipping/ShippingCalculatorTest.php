<?php

namespace App\Tests\Shipping;

use App\Shipping\ShippingCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ShippingCalculatorTest extends TestCase
{
    public function testBaseRateForZone(): void
    {
        $quote = (new ShippingCalculator())->quote('2000', 20000, 1);

        $this->assertSame(5500, $quote->cost);
        $this->assertFalse($quote->free);
        $this->assertSame('Litoral y Centro', $quote->zone);
        $this->assertSame([2, 3], [$quote->etaDaysMin, $quote->etaDaysMax]);
    }

    public function testCpaFormatIsAccepted(): void
    {
        $quote = (new ShippingCalculator())->quote('S2000ABC', 20000, 1);

        $this->assertSame('2000', $quote->postcode);
        $this->assertSame(5500, $quote->cost);
    }

    public function testExtraItemsAddASurcharge(): void
    {
        $quote = (new ShippingCalculator())->quote('1000', 20000, 5);

        $this->assertSame(4500 + 2 * 600, $quote->cost);
    }

    public function testFreeShippingFromThreshold(): void
    {
        $quote = (new ShippingCalculator())->quote('9000', ShippingCalculator::FREE_SHIPPING_FROM, 1);

        $this->assertTrue($quote->free);
        $this->assertSame(0, $quote->cost);
        $this->assertSame('Envío gratis', $quote->label);
    }

    public function testJustBelowThresholdPaysShipping(): void
    {
        $quote = (new ShippingCalculator())->quote('9000', ShippingCalculator::FREE_SHIPPING_FROM - 1, 1);

        $this->assertFalse($quote->free);
        $this->assertSame(11000, $quote->cost);
    }

    #[DataProvider('invalidInputs')]
    public function testInvalidInputIsRejected(string $postcode, float $subtotal, int $items): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ShippingCalculator())->quote($postcode, $subtotal, $items);
    }

    /** @return iterable<string, array{string, float, int}> */
    public static function invalidInputs(): iterable
    {
        yield 'letras' => ['abcd', 1000, 1];
        yield 'muy corto' => ['200', 1000, 1];
        yield 'muy largo' => ['20000', 1000, 1];
        yield 'empieza con cero' => ['0123', 1000, 1];
        yield 'subtotal negativo' => ['2000', -1, 1];
        yield 'sin productos' => ['2000', 1000, 0];
    }
}
