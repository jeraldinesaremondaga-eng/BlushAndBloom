<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use PDOStatement;

abstract class Repository
{
    public function __construct(protected PDO $pdo)
    {
    }

    protected function run(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement;
    }
}
