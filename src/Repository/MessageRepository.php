<?php

declare(strict_types=1);

namespace App\Repository;

final class MessageRepository extends Repository
{
    public function create(string $name, string $email, string $body): void
    {
        $this->run(
            'INSERT INTO messages (name, email, body) VALUES (:name, :email, :body)',
            ['name' => $name, 'email' => $email, 'body' => $body],
        );
    }

    public function all(): array
    {
        return $this->run('SELECT * FROM messages ORDER BY id DESC')->fetchAll();
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM messages WHERE id = :id', ['id' => $id]);
    }
}
