<?php

declare(strict_types=1);

namespace App\Repository;

use App\Currency;
use App\OrderStatus;

final class OrderRepository extends Repository
{
    /**
     * @param array<string, string> $customer
     * @param list<array{product: array, quantity: int, total_cents: int}> $lines
     */
    public function create(array $customer, array $lines, string $delivery, int $shippingCents, string $payment): int
    {
        $subtotal = array_sum(array_column($lines, 'total_cents'));
        $currency = Currency::current();

        $this->pdo->beginTransaction();
        try {
            $this->run(
                'INSERT INTO orders (customer_name, customer_email, phone, address, city, postcode, country, delivery, payment, notes, subtotal_cents, shipping_cents, total_cents, currency_code, exchange_rate)
                 VALUES (:name, :email, :phone, :address, :city, :postcode, :country, :delivery, :payment, :notes, :subtotal, :shipping, :total, :currency_code, :exchange_rate)',
                [
                    'name' => $customer['name'],
                    'email' => $customer['email'],
                    'phone' => $customer['phone'],
                    'address' => $customer['address'],
                    'city' => $customer['city'],
                    'postcode' => $customer['postcode'],
                    'country' => $customer['country'],
                    'delivery' => $delivery,
                    'payment' => $payment,
                    'notes' => $customer['notes'],
                    'subtotal' => $subtotal,
                    'shipping' => $shippingCents,
                    'total' => $subtotal + $shippingCents,
                    'currency_code' => $currency['code'],
                    'exchange_rate' => $currency['rate'],
                ],
            );
            $orderId = (int) $this->pdo->lastInsertId();
            foreach ($lines as $line) {
                $this->run(
                    'INSERT INTO order_items (order_id, product_id, quantity, unit_price_cents) VALUES (:order, :product, :quantity, :price)',
                    [
                        'order' => $orderId,
                        'product' => $line['product']['id'],
                        'quantity' => $line['quantity'],
                        'price' => $line['product']['price_cents'],
                    ],
                );
            }
            $this->pdo->commit();
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
        return $orderId;
    }

    public function find(int $id): ?array
    {
        $order = $this->run('SELECT * FROM orders WHERE id = :id', ['id' => $id])->fetch();
        if (!$order) {
            return null;
        }
        $order['items'] = $this->itemsFor([$id])[$id] ?? [];
        return $order;
    }

    public function all(): array
    {
        $orders = $this->run('SELECT * FROM orders ORDER BY id DESC')->fetchAll();
        $items = $this->itemsFor(array_column($orders, 'id'));
        foreach ($orders as &$order) {
            $order['items'] = $items[$order['id']] ?? [];
        }
        return $orders;
    }

    public function updateStatus(int $id, OrderStatus $status): void
    {
        $this->run('UPDATE orders SET status = :status WHERE id = :id', ['status' => $status->value, 'id' => $id]);
    }

    public function updateFulfillment(
        int $id,
        OrderStatus $status,
        string $carrier,
        string $trackingNumber,
        string $adminNote,
    ): void {
        $this->run(
            'UPDATE orders
             SET status = :status,
                 tracking_carrier = :carrier,
                 tracking_number = :tracking,
                 admin_note = :note
             WHERE id = :id',
            [
                'status' => $status->value,
                'carrier' => trim($carrier),
                'tracking' => trim($trackingNumber),
                'note' => trim($adminNote),
                'id' => $id,
            ],
        );
    }

    /** Accountless lookup: accepts "BB-00001" or "1" paired with the customer's email. */
    public function findByReferenceAndEmail(string $orderRef, string $email): ?array
    {
        $cleaned = preg_replace('/^BB-?/i', '', trim($orderRef)) ?? '';
        if ($cleaned === '' || !ctype_digit($cleaned)) {
            return null;
        }
        $id = (int) $cleaned;
        $order = $this->run(
            'SELECT * FROM orders WHERE id = :id AND LOWER(customer_email) = LOWER(:email) LIMIT 1',
            ['id' => $id, 'email' => trim($email)],
        )->fetch();
        if (!$order) {
            return null;
        }
        $order['items'] = $this->itemsFor([$id])[$id] ?? [];
        return $order;
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM orders WHERE id = :id', ['id' => $id]);
    }

    /** @return array<int, list<array>> */
    private function itemsFor(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($orderIds), '?'));
        $statement = $this->pdo->prepare(
            "SELECT order_items.*, products.name AS product_name, products.slug, products.category, products.image_url
             FROM order_items JOIN products ON products.id = order_items.product_id
             WHERE order_items.order_id IN ({$marks}) ORDER BY order_items.id",
        );
        $statement->execute(array_values($orderIds));
        $grouped = [];
        foreach ($statement->fetchAll() as $row) {
            $grouped[$row['order_id']][] = $row;
        }
        return $grouped;
    }
}
