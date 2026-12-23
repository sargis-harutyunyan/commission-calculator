<?php

declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;
use OverflowException;

final class CommissionCalculator
{
    /**
     * @param array<int, string> $percentages level => percent, e.g. [1 => '5', 5 => '0.5']
     */
    public function __construct(private readonly array $percentages)
    {
        if ($percentages === []) {
            throw new InvalidArgumentException('Commission levels are empty');
        }

        foreach ($percentages as $level => $percentage) {
            if (!is_int($level) || $level < 1) {
                throw new InvalidArgumentException("Invalid level: {$level}");
            }

            AmountValidator::percentage($percentage);
        }
    }

    public function percentage(int $level): string
    {
        return $this->percentages[$level] ?? throw new InvalidArgumentException('Unknown reseller level');
    }

    public function calculate(string $ggrUsd, int $level): string
    {
        AmountValidator::ggr($ggrUsd);

        $percentage = $this->percentage($level);

        // GGR <= 0 means no profit, so no commission
        if (bccomp($ggrUsd, '0', 2) <= 0) {
            return '0.00';
        }

        $amount = bcdiv(bcmul($ggrUsd, $percentage, 6), '100', 4);

        // 125.4567 -> 125.46
        return bcadd($amount, '0.005', 2);
    }

    public function convert(string $amountUsd, string $rate): string
    {
        AmountValidator::rate($rate);
        AmountValidator::usdAmount($amountUsd);

        // 50 USD / 0.0025 = 20000 AMD
        $amount = bcdiv($amountUsd, $rate, 16);

        // round half up: 125.4567 -> 125.46
        $payout = bcadd($amount, '0.005', 2);

        // a very small rate can give a payout that doesn't fit DECIMAL(20,2)
        if (bccomp($payout, AmountValidator::MAX_AMOUNT, 2) > 0) {
            throw new OverflowException('Payout amount is too large');
        }

        return $payout;
    }
}
