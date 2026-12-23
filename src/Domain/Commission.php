<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Calculated commission, ready to be saved.
 */
final class Commission
{
    public function __construct(
        public readonly int $resellerId,
        public readonly string $sourceTxId,
        public readonly int $level,
        public readonly string $ggrUsd,
        public readonly string $percentage,
        public readonly string $commissionUsd,
        public readonly string $payoutAmount,
        public readonly string $payoutCurrency,
        public readonly string $exchangeRate
    ) {}
}
