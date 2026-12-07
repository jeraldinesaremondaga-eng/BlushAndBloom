<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;

class CartService
{
    public const MAX_QTY = 20;

    public function __construct(private CurrencyService $currency)
    {
    }

    public function add(int $productId, int $quantity): void
    {
        $items = $this->items();
        $items[$productId] = min(self::MAX_QTY, ($items[$productId] ?? 0) + $quantity);
        session()->put('cart', $items);
    }

    public function set(int $productId, int $quantity): void
    {
        $items = $this->items();
        if ($quantity <= 0) {
            unset($items[$productId]);
        } else {
            $items[$productId] = min(self::MAX_QTY, $quantity);
        }
        session()->put('cart', $items);
    }

    public function clear(): void
    {
        session()->forget('cart');
    }

    public function lines(): array
    {
        $items = $this->items();
        if ($items === []) {
            return [];
        }

        $products = Product::query()
            ->whereIn('id', array_keys($items))
            ->orderBy('id')
            ->get();

        $lines = [];
        foreach ($products as $product) {
            $quantity = $items[(int) $product->id] ?? 0;
            if ($quantity <= 0) {
                continue;
            }
            $lines[] = [
                'product' => $product,
                'quantity' => $quantity,
                'total_cents' => $product->price_cents * $quantity,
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

    public function state(): array
    {
        $lines = $this->lines();
        $subtotal = array_sum(array_column($lines, 'total_cents'));
        $freeOver = (int) config('shop.free_shipping_over_cents', 0);
        $remaining = max(0, $freeOver - $subtotal);

        return [
            'count' => array_sum(array_column($lines, 'quantity')),
            'subtotal' => $this->currency->format($subtotal),
            'freeShipping' => [
                'enabled' => $freeOver > 0,
                'threshold' => $this->currency->format($freeOver),
                'remaining' => $this->currency->format($remaining),
                'reached' => $freeOver > 0 && $remaining === 0 && $subtotal > 0,
                'progress' => $freeOver > 0 ? min(1, $subtotal / $freeOver) : 0,
            ],
            'lines' => array_map(fn (array $line): array => [
                'id' => (int) $line['product']->id,
                'slug' => $line['product']->slug,
                'name' => $line['product']->name,
                'category' => $line['product']->category,
                'image' => $line['product']->image_url,
                'price' => $this->currency->format($line['product']->price_cents),
                'quantity' => $line['quantity'],
                'total' => $this->currency->format($line['total_cents']),
            ], $lines),
        ];
    }

    private function items(): array
    {
        $raw = session('cart', []);
        if (! is_array($raw)) {
            return [];
        }

        $clean = [];
        foreach ($raw as $id => $qty) {
            $clean[(int) $id] = (int) $qty;
        }

        return $clean;
    }
}
