<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Database
{
    private PDO $pdo;

    public function __construct(string $path, string $schemaPath)
    {
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        $this->pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec('PRAGMA foreign_keys = ON');

        $hadOldOrders = $this->setAsideOldOrders();
        $this->pdo->exec((string) file_get_contents($schemaPath));
        $this->ensureColumns();
        $this->pdo->exec((string) file_get_contents(dirname($schemaPath) . '/seed.sql'));
        if ($hadOldOrders) {
            $this->copyOldOrders();
        }
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /** The first version of the shop stored one product per order. Move those aside so they can be converted. */
    private function setAsideOldOrders(): bool
    {
        $columns = array_column($this->pdo->query('PRAGMA table_info(orders)')->fetchAll(), 'name');
        if (!in_array('product_id', $columns, true)) {
            return false;
        }
        $this->pdo->exec('DROP TABLE IF EXISTS orders_old');
        $this->pdo->exec('ALTER TABLE orders RENAME TO orders_old');
        return true;
    }

    private function copyOldOrders(): void
    {
        $this->pdo->beginTransaction();
        $this->pdo->exec(
            'INSERT INTO orders (id, customer_name, customer_email, subtotal_cents, shipping_cents, total_cents, status, created_at)
             SELECT id, customer_name, customer_email, total_cents, 0, total_cents, status, created_at FROM orders_old',
        );
        $this->pdo->exec(
            'INSERT INTO order_items (order_id, product_id, quantity, unit_price_cents)
             SELECT id, product_id, quantity, total_cents / quantity FROM orders_old',
        );
        $this->pdo->exec('DROP TABLE orders_old');
        $this->pdo->commit();
    }

    private function ensureColumns(): void
    {
        $orderCols = array_column($this->pdo->query('PRAGMA table_info(orders)')->fetchAll(), 'name');
        $orderAdditions = [
            'currency_code' => "TEXT NOT NULL DEFAULT 'USD'",
            'exchange_rate' => 'REAL NOT NULL DEFAULT 1.0',
            'tracking_carrier' => "TEXT NOT NULL DEFAULT ''",
            'tracking_number' => "TEXT NOT NULL DEFAULT ''",
            'admin_note' => "TEXT NOT NULL DEFAULT ''",
        ];
        foreach ($orderAdditions as $col => $def) {
            if (!in_array($col, $orderCols, true)) {
                $this->pdo->exec("ALTER TABLE orders ADD COLUMN {$col} {$def}");
            }
        }

        $msgCols = array_column($this->pdo->query('PRAGMA table_info(messages)')->fetchAll(), 'name');
        $msgAdditions = [
            'topic' => "TEXT NOT NULL DEFAULT 'general'",
            'order_ref' => "TEXT NOT NULL DEFAULT ''",
            'status' => "TEXT NOT NULL DEFAULT 'open'",
            'admin_reply' => "TEXT NOT NULL DEFAULT ''",
            'replied_at' => "TEXT NOT NULL DEFAULT ''",
        ];
        foreach ($msgAdditions as $col => $def) {
            if (!in_array($col, $msgCols, true)) {
                $this->pdo->exec("ALTER TABLE messages ADD COLUMN {$col} {$def}");
            }
        }
    }
}
