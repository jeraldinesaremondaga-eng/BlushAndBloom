<?php

declare(strict_types=1);

namespace App;

use App\Repository\ProductRepository;

/** The shopping bag. It lives in the visitor's session and prices always come from the database. */
final class Cart
{
    public const MAX_QTY = 20;

    public function __construct(private ProductRepository $products)
    {
    }

    public function add(int $productId, int $quantity): void
    {
        $items = $this->items();
        $items[$productId] = min(self::MAX_QTY, ($items[$productId] ?? 0) + $quantity);
        $_SESSION['cart'] = $items;
    }

    public function set(int $productId, int $quantity): void
    {
        $items = $this->items();
        if ($quantity <= 0) {
            unset($items[$productId]);
        } else {
            $items[$productId] = min(self::MAX_QTY, $quantity);
        }
        $_SESSION['cart'] = $items;
    }

    public function clear(): void
    {
        unset($_SESSION['cart']);
    }

    /** @return list<array{product: array, quantity: int, total_cents: int}> */
    public function lines(): array
    {
        $items = $this->items();
        $found = $this->products->findMany(array_keys($items));
        $lines = [];
        foreach ($found as $product) {
            $quantity = $items[(int) $product['id']];
            $lines[] = [
                'product' => $product,
                'quantity' => $quantity,
                'total_cents' => (int) $product['price_cents'] * $quantity,
            ];
        }
        return $lines;
    }

    public function subtotal(): int
    {
        return array_sum(array_column($this->lines(), 'total_cents'));
    }

    public function isEmpty(): bool
    {
        return $this->lines() === [];
    }

    /** The bag as plain data, used by the page's bag drawer. */
    public function state(): array
    {
        $lines = $this->lines();
        $subtotal = array_sum(array_column($lines, 'total_cents'));
        $freeOver = (int) config('free_shipping_over_cents', 0);
        $remaining = max(0, $freeOver - $subtotal);

        return [
            'count' => array_sum(array_column($lines, 'quantity')),
            'subtotal' => money($subtotal),
            'freeShipping' => [
                'enabled' => $freeOver > 0,
                'threshold' => money($freeOver),
                'remaining' => money($remaining),
                'reached' => $freeOver > 0 && $remaining === 0 && $subtotal > 0,
                'progress' => $freeOver > 0 ? min(1, $subtotal / $freeOver) : 0,
            ],
            'lines' => array_map(static fn (array $line): array => [
                'id' => (int) $line['product']['id'],
                'slug' => $line['product']['slug'],
                'name' => $line['product']['name'],
                'category' => $line['product']['category'],
                'image' => $line['product']['image_url'],
                'price' => money((int) $line['product']['price_cents']),
                'quantity' => $line['quantity'],
                'total' => money($line['total_cents']),
            ], $lines),
        ];
    }

    private function items(): array
    {
        return array_map('intval', $_SESSION['cart'] ?? []);
    }
}
