<?php

declare(strict_types=1);

namespace App\Controller;

use App\Cart;
use App\Flash;
use App\Form;
use App\Locations;
use App\Repository\OrderRepository;
use App\Repository\SettingsRepository;
use App\Shipping;
use App\View;
use App\Webhook;

final class CheckoutController
{
    public function __construct(
        private View $view,
        private Cart $cart,
        private OrderRepository $orders,
        private Flash $flash,
        private Locations $locations,
        private SettingsRepository $settings,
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
        $firstName = $form->text('first_name', 'First name', 40);
        $lastName = $form->text('last_name', 'Last name', 40);
        $phone = $form->phone('phone', 'Phone');
        $email = $form->email('email');
        $address = $form->text('address', 'Street address', 120);
        $rawCountry = $form->text('country', 'Country', 80);
        $rawCity = $form->text('city', 'City', 100);
        $rawPostcode = $form->text('postcode', 'Postcode', 20, false);
        $notes = $form->text('notes', 'Delivery notes', 300, false);

        $countryName = $rawCountry;
        $cityName = $rawCity;
        $postcode = $rawPostcode;

        if ($rawCountry !== '') {
            $countryRow = $this->locations->findCountry($rawCountry);
            if ($countryRow === null) {
                $form->addError('country', "'{$rawCountry}' is not a valid country. Choose a country from the list.");
            } else {
                $countryName = $countryRow['name'];
                if ($rawCity !== '') {
                    $canonicalCity = $this->locations->canonicalCity($countryRow['iso'], $rawCity);
                    if ($canonicalCity === null) {
                        $form->addError('city', "'{$rawCity}' was not found in {$countryRow['name']}. Choose a valid city from the list.");
                    } else {
                        $cityName = $canonicalCity;
                    }
                }
                if (!$this->locations->validatePostcode($countryRow, $rawPostcode)) {
                    if ($rawPostcode === '') {
                        $form->addError('postcode', "Postcode is required for {$countryRow['name']}.");
                    } else {
                        $form->addError('postcode', "'{$rawPostcode}' is not a valid postcode format for {$countryRow['name']}.");
                    }
                }
            }
        }

        $customer = [
            'name' => trim($firstName . ' ' . $lastName),
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'city' => $cityName,
            'postcode' => $postcode,
            'country' => $countryName,
            'notes' => $notes,
        ];
        $delivery = $form->choice('delivery', 'delivery option', array_keys(config('shipping')));
        $payment = $form->choice('payment', 'payment option', array_keys(config('payment')));

        if (!$form->passes()) {
            $this->flash->setForm($form->old(), $form->errors());
            $this->flash->set('danger', 'Some details need another look. They are marked below.');
            redirect('/checkout');
        }

        $subtotal = array_sum(array_column($lines, 'total_cents'));
        $shippingCents = Shipping::quote($delivery, $subtotal);
        $orderId = $this->orders->create($customer, $lines, $delivery, $shippingCents, $payment);

        Webhook::notify($this->settings, 'order.created', 'New order ' . order_number($orderId), [
            'Customer' => "{$customer['name']} ({$customer['email']})",
            'Phone' => $customer['phone'],
            'Location' => "{$customer['city']}, {$customer['country']}",
            'Payment' => (string) config("payment.{$payment}.label", $payment),
            'Total' => money($subtotal + $shippingCents),
        ]);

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
