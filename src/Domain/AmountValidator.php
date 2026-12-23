<?php

declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;

final class AmountValidator
{
    // max value of DECIMAL(20,2)
    public const MAX_AMOUNT = '999999999999999999.99';

    // max value of DECIMAL(22,11)
    public const MAX_RATE = '99999999999.99999999999';

    // GGR can be negative, up to 2 decimals
    public static function ggr(string $value): void
    {
        if (
            !preg_match('/^-?(0|[1-9]\d*)(\.\d{1,2})?$/D', $value)
            || bccomp(ltrim($value, '-'), self::MAX_AMOUNT, 2) > 0
        ) {
            throw new InvalidArgumentException('Invalid GGR');
        }
    }

    // zero or positive USD amount, up to 2 decimals
    public static function usdAmount(string $value): void
    {
        if (
            !preg_match('/^(0|[1-9]\d*)(\.\d{1,2})?$/D', $value)
            || bccomp($value, self::MAX_AMOUNT, 2) > 0
        ) {
            throw new InvalidArgumentException('Invalid USD amount');
        }
    }

    // commission percent from 0 to 100, up to 4 decimals (DECIMAL(7,4))
    public static function percentage(string $value): void
    {
        if (
            !preg_match('/^(0|[1-9]\d*)(\.\d{1,4})?$/D', $value)
            || bccomp($value, '100', 4) > 0
        ) {
            throw new InvalidArgumentException("Invalid commission percentage: {$value}");
        }
    }

    // rate must be > 0, up to 11 decimals
    public static function rate(string $value): void
    {
        if (
            !preg_match('/^(0|[1-9]\d*)(\.\d{1,11})?$/D', $value)
            || bccomp($value, '0', 11) <= 0
            || bccomp($value, self::MAX_RATE, 11) > 0
        ) {
            throw new InvalidArgumentException('Invalid exchange rate');
        }
    }
}
