<?php

declare(strict_types=1);

namespace App\Controller;

use App\Cart;
use App\Flash;
use App\Repository\ProductRepository;

final class CartController
{
    public function __construct(
        private Cart $cart,
        private ProductRepository $products,
        private Flash $flash,
    ) {
    }

    public function state(): void
    {
        json_response($this->cart->state());
    }

    public function add(): void
    {
        $product = $this->products->find((int) ($_POST['product_id'] ?? 0));
        if ($product === null) {
            $this->fail('That product is no longer available.');
        }
        $quantity = max(1, min(Cart::MAX_QTY, (int) ($_POST['quantity'] ?? 1)));
        $this->cart->add((int) $product['id'], $quantity);

        if (wants_json()) {
            json_response($this->cart->state() + ['added' => $product['name']]);
        }
        $this->flash->set('success', "{$product['name']} is in your bag.");
        back('/shop');
    }

    public function set(): void
    {
        $product = $this->products->find((int) ($_POST['product_id'] ?? 0));
        if ($product === null) {
            $this->fail('That product is no longer available.');
        }
        $this->cart->set((int) $product['id'], (int) ($_POST['quantity'] ?? 0));

        if (wants_json()) {
            json_response($this->cart->state());
        }
        back('/checkout');
    }

    private function fail(string $message): never
    {
        if (wants_json()) {
            json_response(['error' => $message], 404);
        }
        $this->flash->set('danger', $message);
        redirect('/shop');
    }
}
