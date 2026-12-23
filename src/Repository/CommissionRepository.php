<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Commission;
use PDO;

final class CommissionRepository
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * @return array<string, string>|null
     */
    public function find(int $resellerId, string $sourceTxId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, reseller_id, source_tx_id, reseller_level, ggr_usd,
                    percentage, commission_usd, payout_amount,
                    payout_currency, exchange_rate
            FROM commissions
            WHERE reseller_id = ? AND source_tx_id = ?'
        );
        $stmt->execute([$resellerId, $sourceTxId]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // PDO returns integer columns as int since PHP 8.1, keep all values as strings
        return $row === false ? null : array_map('strval', $row);
    }

    public function insert(Commission $commission): string
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO commissions
            (reseller_id, source_tx_id, reseller_level, ggr_usd,
             percentage, commission_usd, payout_amount,
             payout_currency, exchange_rate)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $commission->resellerId,
            $commission->sourceTxId,
            $commission->level,
            $commission->ggrUsd,
            $commission->percentage,
            $commission->commissionUsd,
            $commission->payoutAmount,
            $commission->payoutCurrency,
            $commission->exchangeRate,
        ]);

        return $this->pdo->lastInsertId();
    }
}
