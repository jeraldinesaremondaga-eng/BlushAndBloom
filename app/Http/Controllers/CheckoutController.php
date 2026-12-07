<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CurrencyService;
use App\Services\LocationService;
use App\Services\ShippingService;
use App\Services\WebhookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cart,
        private CurrencyService $currency,
        private LocationService $locations,
        private ShippingService $shipping,
        private WebhookService $webhook,
    ) {
    }

    public function show(): View|RedirectResponse
    {
        $lines = $this->cart->lines();
        if ($lines === []) {
            return redirect()->route('shop.index')
                ->with('flash', ['type' => 'info', 'message' => 'Your bag is empty. Add something first.']);
        }

        $subtotal = $this->cart->subtotal();
        $standardCents = $this->shipping->quote('standard', $subtotal);
        $expressCents = $this->shipping->quote('express', $subtotal);

        return view('checkout', [
            'title' => 'Checkout | Blush and Bloom',
            'lines' => $lines,
            'subtotal' => $subtotal,
            'standardCents' => $standardCents,
            'expressCents' => $expressCents,
            'defaultCountry' => $this->currency->defaultCountry(),
            'initialPhoneIso' => strtolower($this->currency->current()['country_code'] ?: 'ph'),
        ]);
    }

    public function place(Request $request): RedirectResponse
    {
        $lines = $this->cart->lines();
        if ($lines === []) {
            return redirect()->route('shop.index')
                ->with('flash', ['type' => 'info', 'message' => 'Your bag is empty. Add something first.']);
        }

        $shippingKeys = array_keys((array) config('shop.shipping'));
        $paymentKeys = array_keys((array) config('shop.payment'));

        $validator = Validator::make($request->all(), [
            'first_name' => ['required', 'string', 'max:40'],
            'last_name' => ['required', 'string', 'max:40'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:120'],
            'address' => ['required', 'string', 'max:120'],
            'country' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:100'],
            'postcode' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:300'],
            'delivery' => ['required', 'string', Rule::in($shippingKeys)],
            'payment' => ['required', 'string', Rule::in($paymentKeys)],
        ], [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'phone.required' => 'Phone is required.',
            'email.required' => 'Email must be a valid address, like name@gmail.com.',
            'email.email' => 'Email must be a valid address, like name@gmail.com.',
            'address.required' => 'Street address is required.',
            'country.required' => 'Country is required.',
            'city.required' => 'City is required.',
            'delivery.in' => 'Choose a delivery option.',
            'payment.in' => 'Choose a payment option.',
        ]);

        $resolvedCountry = trim((string) $request->input('country', ''));
        $resolvedCity = trim((string) $request->input('city', ''));
        $rawPostcode = trim((string) $request->input('postcode', ''));

        $validator->after(function ($v) use ($request, &$resolvedCountry, &$resolvedCity, $rawPostcode): void {
            $phone = trim((string) $request->input('phone', ''));
            if ($phone !== '' && ! $v->errors()->has('phone')) {
                $digits = preg_replace('/\D+/', '', $phone) ?? '';
                if (preg_match('/^\+?[\d\s().-]+$/', $phone) !== 1 || strlen($digits) < 7 || strlen($digits) > 15) {
                    $v->errors()->add('phone', 'Enter a valid Phone number with country code (for example +63 917 123 4567).');
                }
            }

            if ($resolvedCountry !== '' && ! $v->errors()->has('country')) {
                $countryRow = $this->locations->findCountry($resolvedCountry);
                if ($countryRow === null) {
                    $v->errors()->add('country', "'{$resolvedCountry}' is not a valid country. Choose a country from the list.");
                } else {
                    $resolvedCountry = $countryRow['name'];
                    if ($resolvedCity !== '' && ! $v->errors()->has('city')) {
                        $canonicalCity = $this->locations->canonicalCity($countryRow['iso'], $resolvedCity);
                        if ($canonicalCity === null) {
                            $v->errors()->add('city', "'{$resolvedCity}' was not found in {$countryRow['name']}. Choose a valid city from the list.");
                        } else {
                            $resolvedCity = $canonicalCity;
                        }
                    }
                    if (! $this->locations->validatePostcode($countryRow, $rawPostcode)) {
                        if ($rawPostcode === '') {
                            $v->errors()->add('postcode', "Postcode is required for {$countryRow['name']}.");
                        } else {
                            $v->errors()->add('postcode', "'{$rawPostcode}' is not a valid postcode format for {$countryRow['name']}.");
                        }
                    }
                }
            }
            if ($request->input('payment') === 'card') {
                $cardName = trim((string) $request->input('card_name', ''));
                $cardDigits = preg_replace('/\D+/', '', (string) $request->input('card_number', '')) ?? '';
                $cardExpiry = trim((string) $request->input('card_expiry', ''));
                $cardCvc = preg_replace('/\D+/', '', (string) $request->input('card_cvc', '')) ?? '';

                if ($cardName === '') {
                    $v->errors()->add('card_name', 'Name on card is required.');
                }

                if ($cardDigits === '') {
                    $v->errors()->add('card_number', 'Card number is required.');
                } elseif (strlen($cardDigits) < 13 || strlen($cardDigits) > 19 || ! $this->passesLuhn($cardDigits)) {
                    $v->errors()->add('card_number', 'Enter a valid card number.');
                }

                if ($cardExpiry === '') {
                    $v->errors()->add('card_expiry', 'Expiry date is required.');
                } elseif (preg_match('/^(0[1-9]|1[0-2])\s*\/\s*(\d{2}|\d{4})$/', $cardExpiry, $m) !== 1) {
                    $v->errors()->add('card_expiry', 'Enter a valid expiry date (MM / YY).');
                } else {
                    $expMonth = (int) $m[1];
                    $expYear = strlen($m[2]) === 2 ? (2000 + (int) $m[2]) : (int) $m[2];
                    $curYear = (int) gmdate('Y');
                    $curMonth = (int) gmdate('n');
                    if ($expYear < $curYear || ($expYear === $curYear && $expMonth < $curMonth)) {
                        $v->errors()->add('card_expiry', 'This card has expired.');
                    }
                }

                $isAmex = str_starts_with($cardDigits, '34') || str_starts_with($cardDigits, '37');
                $expectedCvcLen = $isAmex ? 4 : 3;
                if ($cardCvc === '') {
                    $v->errors()->add('card_cvc', 'CVC is required.');
                } elseif (strlen($cardCvc) !== $expectedCvcLen) {
                    $v->errors()->add('card_cvc', "Enter a valid {$expectedCvcLen}-digit security code.");
                }
            }
        });

        if ($validator->fails()) {
            return redirect()->route('checkout.show')
                ->withErrors($validator)
                ->withInput($request->except(['card_number', 'card_expiry', 'card_cvc']))
                ->with('flash', ['type' => 'danger', 'message' => 'Some details need another look. They are marked below.']);
        }

        $validated = $validator->validated();
        $delivery = (string) $validated['delivery'];
        $payment = (string) $validated['payment'];
        $subtotal = array_sum(array_column($lines, 'total_cents'));
        $shippingCents = $this->shipping->quote($delivery, $subtotal);
        $activeCurrency = $this->currency->current();

        $customerName = trim($validated['first_name'] . ' ' . $validated['last_name']);
        $customerEmail = trim((string) $validated['email']);
        $phone = trim((string) $validated['phone']);

        $order = DB::transaction(function () use ($customerName, $customerEmail, $phone, $validated, $resolvedCity, $rawPostcode, $resolvedCountry, $delivery, $payment, $subtotal, $shippingCents, $activeCurrency, $lines): Order {
            $order = Order::query()->create([
                'customer_name' => $customerName,
                'customer_email' => $customerEmail,
                'phone' => $phone,
                'address' => trim((string) $validated['address']),
                'city' => $resolvedCity,
                'postcode' => $rawPostcode,
                'country' => $resolvedCountry,
                'delivery' => $delivery,
                'payment' => $payment,
                'notes' => trim((string) ($validated['notes'] ?? '')),
                'subtotal_cents' => $subtotal,
                'shipping_cents' => $shippingCents,
                'total_cents' => $subtotal + $shippingCents,
                'currency_code' => $activeCurrency['code'],
                'exchange_rate' => $activeCurrency['rate'],
                'status' => OrderStatus::Pending,
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'quantity' => $line['quantity'],
                    'unit_price_cents' => $line['product']->price_cents,
                ]);
            }

            return $order;
        });

        $this->webhook->notify('order.created', 'New order ' . order_number((int) $order->id), [
            'Customer' => "{$customerName} ({$customerEmail})",
            'Phone' => $phone,
            'Location' => "{$resolvedCity}, {$resolvedCountry}",
            'Payment' => (string) config("shop.payment.{$payment}.label", $payment),
            'Total' => $this->currency->format($subtotal + $shippingCents),
        ]);

        $this->cart->clear();
        session()->put('last_order', (int) $order->id);

        return redirect()->route('order.confirmed');
    }

    public function confirmed(): View|RedirectResponse
    {
        $lastOrderId = session('last_order');
        $order = $lastOrderId !== null
            ? Order::with('items.product')->find((int) $lastOrderId)
            : null;

        if ($order === null) {
            return redirect()->route('shop.index');
        }

        return view('confirmed', [
            'title' => 'Order placed | Blush and Bloom',
            'order' => $order,
        ]);
    }

    private function passesLuhn(string $digits): bool
    {
        $sum = 0;
        $alt = false;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $n = (int) $digits[$i];
            if ($alt) {
                $n *= 2;
                if ($n > 9) {
                    $n -= 9;
                }
            }
            $sum += $n;
            $alt = ! $alt;
        }

        return $sum % 10 === 0;
    }
}
