<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Domain\CommissionCalculator;
use App\Dto\CommissionRequest;
use App\Repository\CommissionRepository;
use App\Repository\ExchangeRateRepository;
use App\Repository\LevelRepository;
use App\Service\CommissionService;

$pdo = new PDO(
    'mysql:host=127.0.0.1;dbname=your_db;charset=utf8mb4',
    'your_user',
    'your_pass',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$levels = (new LevelRepository($pdo))->findAll();

$service = new CommissionService(
    new CommissionCalculator($levels),
    new CommissionRepository($pdo),
    new ExchangeRateRepository($pdo)
);

$request = new CommissionRequest(
    resellerId: 42,
    level: 5,
    currency: 'AMD',
    ggrUsd: '1000.00',
    sourceTxId: 'provider-tx-123'
);

print_r($service->processCommission($request));
