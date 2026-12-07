@extends('layouts.app')

@section('content')
@php
    $orderSteps = [
        'pending' => ['label' => 'Order placed', 'desc' => 'We received your order and are confirming your details.'],
        'paid' => ['label' => 'Confirmed & paid', 'desc' => 'Payment verified. Your order is being packed with care.'],
        'shipped' => ['label' => 'Shipped', 'desc' => 'Handed over to the courier and on its way to you.'],
        'delivered' => ['label' => 'Delivered', 'desc' => 'Delivered to your shipping address. Enjoy your glow!'],
    ];
    $stepIndex = ['pending' => 0, 'paid' => 1, 'shipped' => 2, 'delivered' => 3];
@endphp
<section class="page-head">
    <div class="container">
        <h1 class="page-head__title">Track your order</h1>
        <p class="page-head__note">Enter your order number (like <strong>BB-00001</strong>) and the email you used at checkout.</p>
    </div>
</section>

<section class="section section--flush">
    <div class="container track-layout">
        <div class="panel track-card">
            <form method="post" action="{{ route('track.lookup') }}" class="fields">
                @csrf
                <div class="field{{ ! empty($formErrors['order_ref']) ? ' has-error' : '' }}">
                    <label for="tr-order">Order number</label>
                    <input id="tr-order" name="order_ref" type="text" required maxlength="30" placeholder="BB-00001" value="{{ $prefillOrder ?? '' }}">
                    @if (! empty($formErrors['order_ref']))
                        <p class="field__error">{{ $formErrors['order_ref'] }}</p>
                    @endif
                </div>
                <div class="field{{ ! empty($formErrors['email']) ? ' has-error' : '' }}">
                    <label for="tr-email">Email used at checkout</label>
                    <input id="tr-email" name="email" type="email" required maxlength="120" placeholder="you@gmail.com" value="{{ $prefillEmail ?? '' }}">
                    @if (! empty($formErrors['email']))
                        <p class="field__error">{{ $formErrors['email'] }}</p>
                    @endif
                </div>
                <div class="field--full">
                    <button class="btn btn-bloom btn-lg" type="submit">Find my order</button>
                </div>
            </form>

            @if (! empty($notFound))
                <div class="track-alert" role="alert">
                    <strong>We couldn't find an order matching those details.</strong>
                    <p>Double-check your order number (e.g. <code>BB-00001</code>) and email address, or <a class="link-plain" href="{{ route('contact.show') }}#write">write to us</a> and we'll look it up for you.</p>
                </div>
            @endif

            @if (! empty($storeNotice))
                <p class="track-notice">{{ $storeNotice }}</p>
            @endif
        </div>

        @if ($order !== null)
            @php
                $ordCur = (string) ($order->currency_code ?: 'USD');
                $ordRate = $order->exchange_rate > 0 ? (float) $order->exchange_rate : null;
                $status = $order->status->value;
                $currentIdx = $stepIndex[$status] ?? -1;
                $orderNo = order_number((int) $order->id);
                $paymentLabel = (string) config("shop.payment.{$order->payment}.label", ucfirst((string) $order->payment));
                $deliveryLabel = (string) config("shop.shipping.{$order->delivery}.label", ucfirst((string) $order->delivery));
                $helpUrl = route('contact.show', [
                    'order' => $orderNo,
                    'email' => $order->customer_email,
                    'name' => $order->customer_name,
                    'topic' => 'order',
                ]) . '#write';
            @endphp
            <div class="panel track-result">
                <div class="track-result__head">
                    <div>
                        <p class="track-result__eyebrow">Order {{ $orderNo }}</p>
                        <h2 class="track-result__title">Hi {{ explode(' ', trim((string) $order->customer_name))[0] ?: 'there' }}, here's your order status</h2>
                        <p class="muted">Placed on {{ $order->created_at?->format('Y-m-d H:i:s') }} (UTC)</p>
                    </div>
                    <span class="badge badge--lg badge--{{ $status }}">{{ ucfirst($status) }}</span>
                </div>

                @if ($status === 'cancelled')
                    <div class="track-alert">
                        <strong>This order has been cancelled.</strong>
                        <p>If you believe this was a mistake or have a question about a refund, reach out below with your order number.</p>
                    </div>
                @else
                    <ol class="track-stepper" aria-label="Order progress">
                        @foreach ($orderSteps as $stepKey => $step)
                            @php
                                $i = $loop->index;
                                $cls = $i < $currentIdx ? 'is-done' : ($i === $currentIdx ? 'is-current' : '');
                            @endphp
                            <li class="{{ $cls }}">
                                <span class="track-stepper__dot" aria-hidden="true">{{ $i < $currentIdx ? '✓' : ($i + 1) }}</span>
                                <div>
                                    <strong>{{ $step['label'] }}</strong>
                                    <p>{{ $step['desc'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif

                @if (! empty($order->tracking_number) || ! empty($order->tracking_carrier))
                    <div class="track-shipment">
                        <div>
                            <span class="muted">Courier</span>
                            <strong>{{ $order->tracking_carrier ?: 'Standard courier' }}</strong>
                        </div>
                        @if (! empty($order->tracking_number))
                            <div>
                                <span class="muted">Tracking number</span>
                                <code>{{ $order->tracking_number }}</code>
                            </div>
                        @endif
                    </div>
                @endif

                <div class="track-grid">
                    <div>
                        <h3>Items</h3>
                        <ul class="summary__lines" role="list">
                            @foreach ($order->items as $item)
                                <li class="summary__line tone-{{ $item->product?->category ?? 'face' }}">
                                    <span class="thumb art">
                                        <img src="{{ $item->product?->image_url ?? '' }}" alt="" onerror="this.remove()">
                                        <span class="thumb__qty" aria-hidden="true">{{ (int) $item->quantity }}</span>
                                    </span>
                                    <span class="summary__name">{{ $item->product?->name ?? 'Product' }}</span>
                                    <span class="summary__price">{{ money((int) $item->unit_price_cents * (int) $item->quantity, $ordCur, $ordRate) }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <dl class="totals">
                            <div><dt>Subtotal</dt><dd>{{ money((int) $order->subtotal_cents, $ordCur, $ordRate) }}</dd></div>
                            <div><dt>Shipping ({{ $deliveryLabel }})</dt><dd>{{ (int) $order->shipping_cents === 0 ? 'Free' : money((int) $order->shipping_cents, $ordCur, $ordRate) }}</dd></div>
                            <div class="totals__grand"><dt>Total</dt><dd>{{ money((int) $order->total_cents, $ordCur, $ordRate) }}</dd></div>
                        </dl>
                    </div>
                    <div class="track-meta">
                        <h3>Delivery details</h3>
                        <p>
                            {{ $order->customer_name }}<br>
                            {{ $order->address }}<br>
                            {{ $order->city }}{{ $order->postcode !== '' ? ', ' . $order->postcode : '' }}<br>
                            {{ $order->country }}
                        </p>
                        <h3>Payment</h3>
                        <p>{{ $paymentLabel }}</p>
                        <div class="track-help">
                            <p class="muted">Need to change your address, ask about delivery, or cancel?</p>
                            <a class="btn btn-ink btn-sm" href="{{ $helpUrl }}">Contact support about {{ $orderNo }}</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
