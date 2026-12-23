<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Domain\CommissionCalculator;
use App\Dto\CommissionRequest;
use App\Repository\CommissionRepository;
use App\Repository\ExchangeRateRepository;
use App\Service\CommissionService;
use InvalidArgumentException;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CommissionServiceTest extends TestCase
{
    private PDO $pdo;
    private CommissionService $service;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

        // amounts are TEXT and padded as MySQL returns them: SQLite has no exact DECIMAL type
        $this->pdo->exec('CREATE TABLE rates (currency TEXT PRIMARY KEY, rate TEXT NOT NULL)');
        $this->pdo->exec(
            'CREATE TABLE commissions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                reseller_id INTEGER NOT NULL,
                source_tx_id TEXT NOT NULL,
                reseller_level INTEGER NOT NULL,
                ggr_usd TEXT NOT NULL,
                percentage TEXT NOT NULL,
                commission_usd TEXT NOT NULL,
                payout_amount TEXT NOT NULL,
                payout_currency TEXT NOT NULL,
                exchange_rate TEXT NOT NULL,
                UNIQUE (reseller_id, source_tx_id)
            )'
        );
        $this->pdo->exec("INSERT INTO rates (currency, rate) VALUES ('AMD', '0.00250000000')");

        $this->service = new CommissionService(
            new CommissionCalculator([1 => '5.0000', 5 => '0.5000']),
            new CommissionRepository($this->pdo),
            new ExchangeRateRepository($this->pdo)
        );
    }

    public function testSavesCommissionInResellerCurrency(): void
    {
        $result = $this->service->processCommission($this->request());

        self::assertSame('50.00', $result['commission_usd']);
        self::assertSame('20000.00', $result['payout_amount']);
        self::assertSame('AMD', $result['payout_currency']);
        self::assertSame(1, $this->countCommissions());
    }

    public function testUsdPayoutNeedsNoExchangeRate(): void
    {
        $result = $this->service->processCommission($this->request(currency: 'USD'));

        self::assertSame('50.00', $result['payout_amount']);
        self::assertSame('1.00000000000', $result['exchange_rate']);
    }

    public function testNegativeGgrIsSavedWithZeroPayout(): void
    {
        $result = $this->service->processCommission($this->request(ggrUsd: '-100.00'));

        self::assertSame('0.00', $result['commission_usd']);
        self::assertSame('0.00', $result['payout_amount']);
        self::assertSame(1, $this->countCommissions());
    }

    public function testRepeatedTransactionReturnsTheSameRecord(): void
    {
        $first = $this->service->processCommission($this->request());
        $second = $this->service->processCommission($this->request());

        // same keys, order and types for new and existing records
        self::assertSame($first, $second);
        self::assertSame(1, $this->countCommissions());
    }

    public function testRepeatedTransactionWithAnotherAmountIsRejected(): void
    {
        $this->service->processCommission($this->request());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Already processed with different parameters');

        $this->service->processCommission($this->request(ggrUsd: '2000.00'));
    }

    public function testUnknownCurrencyIsRejected(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No exchange rate for EUR');

        $this->service->processCommission($this->request(currency: 'EUR'));
    }

    public function testTransactionIdWithSpacesAroundIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->request(sourceTxId: 'tx-1 ');
    }

    private function request(
        string $currency = 'AMD',
        string $ggrUsd = '1000.00',
        string $sourceTxId = 'tx-1'
    ): CommissionRequest {
        return new CommissionRequest(
            resellerId: 42,
            level: 1,
            currency: $currency,
            ggrUsd: $ggrUsd,
            sourceTxId: $sourceTxId
        );
    }

    private function countCommissions(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM commissions')->fetchColumn();
    }
}
