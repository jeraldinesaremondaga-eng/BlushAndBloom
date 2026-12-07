<?php

declare(strict_types=1);

namespace App\Controller;

use App\Cart;
use App\Flash;
use App\Form;
use App\Repository\OrderRepository;
use App\Shipping;
use App\View;

final class CheckoutController
{
    public function __construct(
        private View $view,
        private Cart $cart,
        private OrderRepository $orders,
        private Flash $flash,
    ) {
    }

    public function show(): void
    {
        $lines = $this->cart->lines();
        if ($lines === []) {
            $this->flash->set('info', 'Your bag is empty. Add something first.');
            redirect('/shop');
        }
        $this->view->render('checkout', [
            'title' => 'Checkout | Blush and Bloom',
            'lines' => $lines,
            'subtotal' => $this->cart->subtotal(),
        ]);
    }

    public function place(): void
    {
        $lines = $this->cart->lines();
        if ($lines === []) {
            $this->flash->set('info', 'Your bag is empty. Add something first.');
            redirect('/shop');
        }

        $form = new Form($_POST);
        $customer = [
            'name' => $form->text('name', 'Full name', 80),
            'email' => $form->email('email'),
            'phone' => $form->text('phone', 'Phone', 30, false),
            'address' => $form->text('address', 'Street address', 120),
            'city' => $form->text('city', 'City', 80),
            'postcode' => $form->text('postcode', 'Postcode', 20),
            'country' => $form->text('country', 'Country', 60),
            'notes' => $form->text('notes', 'Delivery notes', 300, false),
        ];
        $delivery = $form->choice('delivery', 'delivery option', array_keys(config('shipping')));
        $payment = $form->choice('payment', 'payment option', array_keys(config('payment')));

        if (!$form->passes()) {
            $this->flash->setForm($form->old(), $form->errors());
            $this->flash->set('danger', 'Some details need another look. They are marked below.');
            redirect('/checkout');
        }

        $subtotal = array_sum(array_column($lines, 'total_cents'));
        $orderId = $this->orders->create($customer, $lines, $delivery, Shipping::quote($delivery, $subtotal), $payment);

        $this->cart->clear();
        $_SESSION['last_order'] = $orderId;
        redirect('/order/confirmed');
    }

    public function confirmed(): void
    {
        $order = isset($_SESSION['last_order']) ? $this->orders->find((int) $_SESSION['last_order']) : null;
        if ($order === null) {
            redirect('/shop');
        }
        $this->view->render('confirmed', ['title' => 'Order placed | Blush and Bloom', 'order' => $order]);
    }
}
