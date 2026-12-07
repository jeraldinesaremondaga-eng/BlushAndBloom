<?php
$first = explode(' ', trim($order['customer_name']))[0] ?? '';
$payment = config("payment.{$order['payment']}");
$delivery = config("shipping.{$order['delivery']}");
$orderCurrency = (string) ($order['currency_code'] ?? 'USD');
$orderRate = isset($order['exchange_rate']) && (float) $order['exchange_rate'] > 0 ? (float) $order['exchange_rate'] : null;
?>
<section class="section confirmed" data-clear-checkout>
    <div class="container confirmed__wrap">
        <svg class="confirmed__mark" viewBox="0 0 120 120" fill="none" aria-hidden="true">
            <circle class="confirmed__ring" cx="60" cy="60" r="54" stroke="currentColor" stroke-width="4"/>
            <path class="confirmed__tick" d="M36 62l16 16 32-36" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <h1 class="confirmed__title">Thank you, <?= e($first) ?>.</h1>
        <p class="confirmed__lede">Your order <strong><?= e(order_number((int) $order['id'])) ?></strong> is in. We'll email <strong><?= e($order['customer_email']) ?></strong> to confirm it.</p>

        <div class="confirmed__grid">
            <div class="panel">
                <h2 class="panel__title">What happens next</h2>
                <ol class="next" role="list">
                    <li>We check your order and email you a confirmation.</li>
                    <li><?= e($payment['note'] ?? 'We will tell you how to pay.') ?></li>
                    <li>We pack it and send it by <?= e(strtolower((string) ($delivery['label'] ?? 'standard'))) ?> delivery, usually <?= e($delivery['eta'] ?? '') ?>.</li>
                </ol>
                <h3 class="panel__sub">Delivering to</h3>
                <p class="address">
                    <?= e($order['customer_name']) ?><br>
                    <?= e($order['address']) ?><br>
                    <?= e($order['city']) ?><?= $order['postcode'] !== '' ? ', ' . e($order['postcode']) : '' ?><br>
                    <?= e($order['country']) ?>
                </p>
            </div>

            <div class="summary summary--static">
                <h2>Order summary</h2>
                <ul class="summary__lines" role="list">
                    <?php foreach ($order['items'] as $item): ?>
                        <li class="summary__line tone-<?= e($item['category']) ?>">
                            <span class="thumb art">
                                <img src="<?= e($item['image_url']) ?>" alt="" onerror="this.remove()">
                                <span class="thumb__qty" aria-hidden="true"><?= (int) $item['quantity'] ?></span>
                            </span>
                            <span class="summary__name"><?= e($item['product_name']) ?><span class="visually-hidden">, quantity <?= (int) $item['quantity'] ?></span></span>
                            <span class="summary__price"><?= e(money((int) $item['unit_price_cents'] * (int) $item['quantity'], $orderCurrency, $orderRate)) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <dl class="totals">
                    <div><dt>Subtotal</dt><dd><?= e(money((int) $order['subtotal_cents'], $orderCurrency, $orderRate)) ?></dd></div>
                    <div><dt>Shipping</dt><dd><?= (int) $order['shipping_cents'] === 0 ? 'Free' : e(money((int) $order['shipping_cents'], $orderCurrency, $orderRate)) ?></dd></div>
                    <div class="totals__grand"><dt>Total</dt><dd><?= e(money((int) $order['total_cents'], $orderCurrency, $orderRate)) ?></dd></div>
                </dl>
            </div>
        </div>

        <div class="confirmed__actions">
            <a class="btn btn-bloom btn-lg" href="/shop">Keep shopping</a>
            <a class="btn btn-quiet btn-lg" href="/track?order=<?= e(rawurlencode(order_number((int) $order['id']))) ?>&amp;email=<?= e(rawurlencode((string) $order['customer_email'])) ?>">Track this order</a>
        </div>
    </div>
</section>
