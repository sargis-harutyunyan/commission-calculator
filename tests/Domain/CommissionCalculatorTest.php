<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\CommissionCalculator;
use InvalidArgumentException;
use OverflowException;
use PHPUnit\Framework\TestCase;

final class CommissionCalculatorTest extends TestCase
{
    private CommissionCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new CommissionCalculator([1 => '5', 2 => '3', 3 => '2', 4 => '1', 5 => '0.5']);
    }

    public function testCalculatesCommissionForEachLevel(): void
    {
        self::assertSame('50.00', $this->calculator->calculate('1000', 1));
        self::assertSame('30.00', $this->calculator->calculate('1000', 2));
        self::assertSame('20.00', $this->calculator->calculate('1000', 3));
        self::assertSame('10.00', $this->calculator->calculate('1000', 4));
        self::assertSame('5.00', $this->calculator->calculate('1000', 5));
    }

    public function testRoundsHalfUp(): void
    {
        // 0.5% of 0.99 = 0.00495
        self::assertSame('0.00', $this->calculator->calculate('0.99', 5));
        // 0.5% of 1.00 = 0.005
        self::assertSame('0.01', $this->calculator->calculate('1.00', 5));
    }

    public function testZeroOrNegativeGgrGivesNoCommission(): void
    {
        self::assertSame('0.00', $this->calculator->calculate('0', 1));
        self::assertSame('0.00', $this->calculator->calculate('-250.50', 1));
    }

    public function testKeepsPrecisionOnLargeAmounts(): void
    {
        // a float would lose the cents here
        self::assertSame('49999999999999999.99', $this->calculator->calculate('999999999999999999.80', 1));
    }

    public function testConvertsUsdToPayoutCurrency(): void
    {
        self::assertSame('20000.00', $this->calculator->convert('50.00', '0.0025'));
        self::assertSame('1950.00', $this->calculator->convert('5.00', '0.00256410256'));
    }

    public function testRejectsPayoutThatDoesNotFitTheColumn(): void
    {
        $this->expectException(OverflowException::class);

        $this->calculator->convert('999999999999999999.99', '0.00000000001');
    }

    public function testRejectsZeroRate(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->convert('5.00', '0');
    }

    public function testRejectsUnknownLevel(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculate('1000', 6);
    }

    public function testRejectsGgrWithMoreThanTwoDecimals(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculate('10.999', 1);
    }
}
