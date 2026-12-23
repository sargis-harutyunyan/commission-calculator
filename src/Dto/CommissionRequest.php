<?php

declare(strict_types=1);

namespace App\Dto;

use App\Domain\AmountValidator;
use InvalidArgumentException;

final class CommissionRequest
{
    public function __construct(
        public readonly int $resellerId,
        public readonly int $level,
        public readonly string $currency,
        public readonly string $ggrUsd,
        public readonly string $sourceTxId
    ) {
        if ($resellerId <= 0) {
            throw new InvalidArgumentException('Invalid reseller id');
        }

        if ($level < 1) {
            throw new InvalidArgumentException('Invalid reseller level');
        }

        if (!preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw new InvalidArgumentException('Invalid currency');
        }

        AmountValidator::ggr($ggrUsd);

        // MySQL ignores trailing spaces when comparing, so "tx" and "tx " would clash
        if ($sourceTxId === '' || trim($sourceTxId) !== $sourceTxId || strlen($sourceTxId) > 128) {
            throw new InvalidArgumentException('Invalid source_tx_id');
        }
    }
}
