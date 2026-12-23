<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class LevelRepository
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * @return array<int, string> level => percentage
     */
    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT level, percentage FROM commission_levels ORDER BY level');

        $levels = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $levels[(int) $row['level']] = (string) $row['percentage'];
        }

        return $levels;
    }
}
