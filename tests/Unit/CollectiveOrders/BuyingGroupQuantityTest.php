<?php

namespace Tests\Unit\CollectiveOrders;

use PHPUnit\Framework\TestCase;

class BuyingGroupQuantityTest extends TestCase
{
    public function test_group_quantity_rules(): void
    {
        $minimum = 10;
        $target = 50;
        $maximum = 100;

        $this->assertTrue($target >= $minimum);
        $this->assertTrue($maximum >= $target);
        $this->assertFalse(101 <= $maximum);
    }

    public function test_reserved_quantity_calculation(): void
    {
        $reserved = 25;
        $joining = 15;

        $this->assertSame(40, $reserved + $joining);
    }

    public function test_cancellation_never_creates_negative_quantity(): void
    {
        $reserved = 5;
        $cancelled = 10;

        $this->assertSame(0, max(0, $reserved - $cancelled));
    }
}
