<?php

declare(strict_types=1);

namespace App\Repository;

final class MessageRepository extends Repository
{
    public function create(
        string $name,
        string $email,
        string $body,
        string $topic = 'general',
        string $orderRef = '',
    ): int {
        $this->run(
            'INSERT INTO messages (name, email, topic, order_ref, body) VALUES (:name, :email, :topic, :order_ref, :body)',
            [
                'name' => $name,
                'email' => $email,
                'topic' => $topic,
                'order_ref' => strtoupper(trim($orderRef)),
                'body' => $body,
            ],
        );
        return (int) $this->pdo->lastInsertId();
    }

    public function all(): array
    {
        return $this->run('SELECT * FROM messages ORDER BY id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $row = $this->run('SELECT * FROM messages WHERE id = :id', ['id' => $id])->fetch();
        return $row ?: null;
    }

    public function updateTicket(int $id, string $status, string $adminReply): void
    {
        $allowed = ['open', 'replied', 'resolved'];
        if (!in_array($status, $allowed, true)) {
            $status = 'open';
        }
        $repliedAt = trim($adminReply) !== '' ? gmdate('Y-m-d H:i:s') : '';
        $this->run(
            'UPDATE messages
             SET status = :status,
                 admin_reply = :reply,
                 replied_at = CASE WHEN :replied_at <> "" THEN :replied_at ELSE replied_at END
             WHERE id = :id',
            [
                'status' => $status,
                'reply' => trim($adminReply),
                'replied_at' => $repliedAt,
                'id' => $id,
            ],
        );
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM messages WHERE id = :id', ['id' => $id]);
    }
}
