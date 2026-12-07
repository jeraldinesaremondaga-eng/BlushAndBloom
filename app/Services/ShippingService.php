<?php

declare(strict_types=1);

namespace App\Services;

class ShippingService
{
    public function methods(): array
    {
        return (array) config('shop.shipping', []);
    }

    public function quote(string $method, int $subtotalCents): int
    {
        $options = $this->methods();
        if (! isset($options[$method])) {
            $method = (string) array_key_first($options);
        }
        $cents = (int) $options[$method]['cents'];
        $freeOver = (int) config('shop.free_shipping_over_cents', 0);
        if ($method === 'standard' && $freeOver > 0 && $subtotalCents >= $freeOver) {
            return 0;
        }

        return $cents;
    }
}
