<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class ExchangeRateRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function findRate(string $currency): ?string
    {
        $stmt = $this->pdo->prepare('SELECT rate FROM rates WHERE currency = ?');
        $stmt->execute([$currency]);
        $rate = $stmt->fetchColumn();

        return $rate === false ? null : (string) $rate;
    }
}
