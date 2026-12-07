<?php

declare(strict_types=1);

namespace App\Repository;

final class ProductRepository extends Repository
{
    public function all(): array
    {
        return $this->run('SELECT * FROM products ORDER BY id')->fetchAll();
    }

    public function find(int $id): ?array
    {
        return $this->run('SELECT * FROM products WHERE id = :id', ['id' => $id])->fetch() ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->run('SELECT * FROM products WHERE slug = :slug', ['slug' => $slug])->fetch() ?: null;
    }

    /** @param list<int> $ids */
    public function findMany(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $statement = $this->pdo->prepare("SELECT * FROM products WHERE id IN ({$marks}) ORDER BY id");
        $statement->execute(array_values($ids));
        return $statement->fetchAll();
    }

    public function others(int $excludeId, int $limit): array
    {
        return $this->run(
            'SELECT * FROM products WHERE id != :id ORDER BY id LIMIT ' . $limit,
            ['id' => $excludeId],
        )->fetchAll();
    }
}
