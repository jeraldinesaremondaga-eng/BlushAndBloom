<?php
$open = array_filter($orders, static fn (array $o): bool => $o['status'] === 'pending');
$revenue = array_sum(array_map(
    static fn (array $o): int => in_array($o['status'], ['paid', 'shipped'], true) ? (int) $o['total_cents'] : 0,
    $orders,
));
$optionLabel = static fn (string $group, string $key): string => (string) config("{$group}.{$key}.label", $key);
?>
<section class="page-head page-head--compact">
    <div class="container">
        <h1 class="page-head__title">Shop admin</h1>
        <div class="stats">
            <div><span class="stats__n"><?= count($open) ?></span><span>waiting for you</span></div>
            <div><span class="stats__n"><?= count($orders) ?></span><span>orders in total</span></div>
            <div><span class="stats__n"><?= e(money($revenue)) ?></span><span>paid or shipped</span></div>
            <div><span class="stats__n"><?= count($messages) ?></span><span>messages</span></div>
        </div>
    </div>
</section>

<section class="section section--flush">
    <div class="container admin">
        <h2 class="admin__title">Orders</h2>
        <?php if ($orders === []): ?>
            <p class="admin__empty">No orders yet. Orders placed in the shop appear here.</p>
        <?php endif; ?>

        <?php foreach ($orders as $order): ?>
            <?php
            $ordCur = (string) ($order['currency_code'] ?? 'USD');
            $ordRate = isset($order['exchange_rate']) && (float) $order['exchange_rate'] > 0 ? (float) $order['exchange_rate'] : null;
            ?>
            <details class="order"<?= $order['status'] === 'pending' ? ' open' : '' ?>>
                <summary>
                    <span class="order__no"><?= e(order_number((int) $order['id'])) ?></span>
                    <span class="order__who"><?= e($order['customer_name']) ?></span>
                    <span class="order__total"><?= e(money((int) $order['total_cents'], $ordCur, $ordRate)) ?></span>
                    <span class="badge badge--<?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span>
                </summary>
                <div class="order__body">
                    <div class="order__cols">
                        <div>
                            <h3>Items</h3>
                            <ul role="list">
                                <?php foreach ($order['items'] as $item): ?>
                                    <li><?= (int) $item['quantity'] ?> &times; <?= e($item['product_name']) ?> <span class="muted">(<?= e(money((int) $item['unit_price_cents'], $ordCur, $ordRate)) ?> each)</span></li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="muted">Subtotal <?= e(money((int) $order['subtotal_cents'], $ordCur, $ordRate)) ?>, shipping <?= e(money((int) $order['shipping_cents'], $ordCur, $ordRate)) ?></p>
                        </div>
                        <div>
                            <h3>Customer</h3>
                            <p>
                                <?= e($order['customer_name']) ?><br>
                                <a href="mailto:<?= e($order['customer_email']) ?>"><?= e($order['customer_email']) ?></a><br>
                                <?= e($order['phone']) ?>
                            </p>
                            <?php if ($order['address'] !== ''): ?>
                                <p>
                                    <?= e($order['address']) ?><br>
                                    <?= e($order['city']) ?> <?= e($order['postcode']) ?><br>
                                    <?= e($order['country']) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <h3>Details</h3>
                            <p>
                                Placed <?= e($order['created_at']) ?> (UTC)<br>
                                Delivery: <?= e($optionLabel('shipping', (string) $order['delivery'])) ?><br>
                                Payment: <?= e($optionLabel('payment', (string) $order['payment'])) ?>
                            </p>
                            <?php if ($order['notes'] !== ''): ?><p><strong>Note:</strong> <?= e($order['notes']) ?></p><?php endif; ?>
                        </div>
                    </div>
                    <div class="order__actions">
                        <form method="post" action="/admin/orders/status" class="inline-form">
                            <?= $this->csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                            <label class="visually-hidden" for="status-<?= (int) $order['id'] ?>">Order status</label>
                            <select id="status-<?= (int) $order['id'] ?>" name="status">
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?= e($status->value) ?>"<?= $status->value === $order['status'] ? ' selected' : '' ?>><?= e(ucfirst($status->value)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-bloom btn-sm" type="submit">Save status</button>
                        </form>
                        <form method="post" action="/admin/orders/delete" data-confirm="Delete this order? This cannot be undone.">
                            <?= $this->csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                            <button class="btn btn-quiet btn-sm" type="submit">Delete order</button>
                        </form>
                    </div>
                </div>
            </details>
        <?php endforeach; ?>

        <h2 class="admin__title">Messages</h2>
        <?php if ($messages === []): ?>
            <p class="admin__empty">No messages yet. Notes sent from the contact page appear here.</p>
        <?php endif; ?>
        <?php foreach ($messages as $message): ?>
            <article class="message">
                <header>
                    <strong><?= e($message['name']) ?></strong>
                    <a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>
                    <span class="muted"><?= e($message['created_at']) ?> (UTC)</span>
                </header>
                <p><?= nl2br(e($message['body'])) ?></p>
                <form method="post" action="/admin/messages/delete" data-confirm="Delete this message?">
                    <?= $this->csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                    <button class="btn btn-quiet btn-sm" type="submit">Delete</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</section>
