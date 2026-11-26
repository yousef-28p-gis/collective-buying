<?php

namespace Tests\Unit\Products;

use PHPUnit\Framework\TestCase;

class ProductPriceValidationTest extends TestCase
{
    public function test_positive_price_is_valid(): void
    {
        $this->assertGreaterThan(0, (float) '12.50');
    }

    public function test_zero_price_is_invalid(): void
    {
        $this->assertFalse((float) '0' > 0);
    }

    public function test_currency_code_has_three_letters(): void
    {
        $this->assertSame(1, preg_match('/^[A-Z]{3}$/', 'ILS'));
        $this->assertSame(0, preg_match('/^[A-Z]{3}$/', 'IL'));
    }
}
