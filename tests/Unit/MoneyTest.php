<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_parse_and_format(): void
    {
        $this->assertSame(15000, Money::parse('150'));
        $this->assertSame(15050, Money::parse('$150.50'));
        $this->assertSame(120000, Money::parse('1,200'));
        $this->assertNull(Money::parse(''));
        $this->assertSame('$1,200.50', Money::format(120050));
        $this->assertSame('—', Money::format(null));
    }
}
