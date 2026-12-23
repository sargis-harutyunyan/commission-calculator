<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\AmountValidator;
use App\Domain\Commission;
use App\Domain\CommissionCalculator;
use App\Dto\CommissionRequest;
use App\Repository\CommissionRepository;
use App\Repository\ExchangeRateRepository;
use PDOException;
use RuntimeException;

final class CommissionService
{
    public function __construct(
        private readonly CommissionCalculator $calculator,
        private readonly CommissionRepository $commissions,
        private readonly ExchangeRateRepository $exchangeRates
    ) {}

    /**
     * @return array<string, string>
     */
    public function processCommission(CommissionRequest $request): array
    {
        $existing = $this->commissions->find($request->resellerId, $request->sourceTxId);

        if ($existing) {
            return $this->checkExisting($existing, $request);
        }

        $commissionUsd = $this->calculator->calculate($request->ggrUsd, $request->level);
        $percentage = $this->calculator->percentage($request->level);

        $rate = '1';
        $payout = $commissionUsd;

        if ($request->currency !== 'USD') {
            $rate = $this->exchangeRates->findRate($request->currency);

            if ($rate === null) {
                throw new RuntimeException("No exchange rate for {$request->currency}");
            }

            // the rate is saved even when commission is zero, so check it here too
            AmountValidator::rate($rate);

            // zero commission needs no conversion
            if (bccomp($commissionUsd, '0', 2) > 0) {
                $payout = $this->calculator->convert($commissionUsd, $rate);
            }
        }

        $commission = new Commission(
            resellerId: $request->resellerId,
            sourceTxId: $request->sourceTxId,
            level: $request->level,
            ggrUsd: $request->ggrUsd,
            percentage: $percentage,
            commissionUsd: $commissionUsd,
            payoutAmount: $payout,
            payoutCurrency: $request->currency,
            exchangeRate: $rate
        );

        try {
            $id = $this->commissions->insert($commission);
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $existing = $this->commissions->find($request->resellerId, $request->sourceTxId);

                if ($existing) {
                    return $this->checkExisting($existing, $request);
                }
            }

            throw $e;
        }

        return [
            'id' => $id,
            'reseller_id' => (string) $commission->resellerId,
            'source_tx_id' => $commission->sourceTxId,
            'reseller_level' => (string) $commission->level,
            'ggr_usd' => bcadd($commission->ggrUsd, '0', 2),
            'percentage' => bcadd($commission->percentage, '0', 4),
            'commission_usd' => $commission->commissionUsd,
            'payout_amount' => $commission->payoutAmount,
            'payout_currency' => $commission->payoutCurrency,
            'exchange_rate' => bcadd($commission->exchangeRate, '0', 11),
        ];
    }

    /**
     * @param array<string, string> $record
     * @return array<string, string>
     */
    private function checkExisting(array $record, CommissionRequest $request): array
    {
        if (
            bccomp($record['ggr_usd'], $request->ggrUsd, 2) !== 0 ||
            (int) $record['reseller_level'] !== $request->level ||
            $record['payout_currency'] !== $request->currency
        ) {
            throw new RuntimeException('Already processed with different parameters');
        }

        return $record;
    }
}
