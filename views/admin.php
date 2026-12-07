<?php
$kpis = $analytics['kpis'];
$payments = $analytics['payments'];
$countries = $analytics['countries'];
$topProducts = $analytics['top_products'];
$activity = $analytics['activity'];
$statusCounts = $kpis['status_counts'];
$optionLabel = static fn (string $group, string $key): string => (string) config("{$group}.{$key}.label", ucfirst($key));
$defaultCarrier = $settings['default_carrier'] ?? '';
$webhookUrl = $settings['webhook_url'] ?? '';
$webhookOnOrder = ($settings['webhook_on_order'] ?? '1') === '1';
$webhookOnMsg = ($settings['webhook_on_message'] ?? '1') === '1';
$storeNotice = $settings['store_notice'] ?? '';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost:8000');
?>
<section class="page-head page-head--compact admin-head">
    <div class="container">
        <div class="admin-head__row">
            <div>
                <p class="admin-head__eyebrow">Store operations</p>
                <h1 class="page-head__title">Admin dashboard</h1>
            </div>
            <div class="admin-head__actions">
                <a class="btn btn-quiet btn-sm" href="/track" target="_blank" rel="noopener">Order tracker</a>
                <a class="btn btn-quiet btn-sm" href="/admin/export/orders.csv">Export orders CSV</a>
                <a class="btn btn-ink btn-sm" href="/admin/export/customers.csv">Export customers CSV</a>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <span class="kpi-card__label">Revenue (confirmed)</span>
                <strong class="kpi-card__val"><?= e(money((int) $kpis['revenue_cents'])) ?></strong>
                <span class="kpi-card__sub">Avg. order <?= e(money((int) $kpis['avg_order_cents'])) ?></span>
            </div>
            <div class="kpi-card<?= ($statusCounts['pending'] + $kpis['open_messages']) > 0 ? ' kpi-card--accent' : '' ?>">
                <span class="kpi-card__label">Needs attention</span>
                <strong class="kpi-card__val"><?= (int) $statusCounts['pending'] + (int) $kpis['open_messages'] ?></strong>
                <span class="kpi-card__sub"><?= (int) $statusCounts['pending'] ?> pending orders · <?= (int) $kpis['open_messages'] ?> open messages</span>
            </div>
            <div class="kpi-card">
                <span class="kpi-card__label">Total orders</span>
                <strong class="kpi-card__val"><?= (int) $kpis['total_orders'] ?></strong>
                <span class="kpi-card__sub"><?= (int) $statusCounts['paid'] ?> paid · <?= (int) $statusCounts['shipped'] ?> shipped · <?= (int) $statusCounts['delivered'] ?> delivered</span>
            </div>
            <div class="kpi-card">
                <span class="kpi-card__label">Customers</span>
                <strong class="kpi-card__val"><?= (int) $kpis['unique_customers'] ?></strong>
                <span class="kpi-card__sub"><?= (int) $kpis['unique_buyers'] ?> buyers · <?= (int) $kpis['repeat_buyers'] ?> repeat (<?= (int) $kpis['repeat_rate'] ?>%)</span>
            </div>
            <div class="kpi-card">
                <span class="kpi-card__label">Support inbox</span>
                <strong class="kpi-card__val"><?= (int) $kpis['open_messages'] ?> <small>open</small></strong>
                <span class="kpi-card__sub"><?= (int) $kpis['replied_messages'] ?> replied · <?= (int) $kpis['resolved_messages'] ?> resolved</span>
            </div>
            <div class="kpi-card">
                <span class="kpi-card__label">Active currency</span>
                <strong class="kpi-card__val"><?= e($currency['symbol']) ?> <?= e($currency['code']) ?></strong>
                <span class="kpi-card__sub">1 USD = <?= e(number_format((float) $currency['rate'], 2)) ?> <?= e($currency['code']) ?></span>
            </div>
        </div>

        <nav class="admin-tabs" role="tablist" aria-label="Admin sections" data-admin-tabs>
            <button class="admin-tab is-active" type="button" role="tab" aria-selected="true" data-tab="overview">Overview</button>
            <button class="admin-tab" type="button" role="tab" aria-selected="false" data-tab="orders">
                Orders <span class="admin-tab__count"><?= count($orders) ?></span>
            </button>
            <button class="admin-tab" type="button" role="tab" aria-selected="false" data-tab="customers">
                Customers <span class="admin-tab__count"><?= count($customers) ?></span>
            </button>
            <button class="admin-tab" type="button" role="tab" aria-selected="false" data-tab="inbox">
                Support inbox <span class="admin-tab__count<?= $kpis['open_messages'] > 0 ? ' is-alert' : '' ?>"><?= (int) $kpis['open_messages'] ?></span>
            </button>
            <button class="admin-tab" type="button" role="tab" aria-selected="false" data-tab="integrations">Integrations</button>
        </nav>
    </div>
</section>

<section class="section section--flush">
    <div class="container admin-wrap" data-admin-root>

        <!-- ==================== OVERVIEW TAB ==================== -->
        <div class="admin-pane" data-pane="overview">
            <div class="panel">
                <div class="dash-card__head">
                    <h2 class="dash-card__title">Order fulfillment pipeline</h2>
                    <span class="muted"><?= (int) $kpis['total_orders'] ?> total orders</span>
                </div>
                <?php $pipelineTotal = max(1, (int) $kpis['total_orders']); ?>
                <div class="pipeline-bar" aria-label="Order status distribution">
                    <?php foreach (['pending', 'paid', 'shipped', 'delivered', 'cancelled'] as $st): ?>
                        <?php $cnt = (int) ($statusCounts[$st] ?? 0); if ($cnt === 0) continue; ?>
                        <span class="pipeline-bar__seg pipeline-bar__seg--<?= $st ?>" style="width: <?= round(($cnt / $pipelineTotal) * 100, 2) ?>%" title="<?= e(ucfirst($st)) ?>: <?= $cnt ?>"></span>
                    <?php endforeach; ?>
                </div>
                <div class="pipeline-legend">
                    <?php foreach (['pending', 'paid', 'shipped', 'delivered', 'cancelled'] as $st): ?>
                        <button type="button" class="pipeline-pill" data-jump-status="<?= $st ?>">
                            <span class="badge badge--<?= $st ?>"><?= e(ucfirst($st)) ?></span>
                            <strong><?= (int) ($statusCounts[$st] ?? 0) ?></strong>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="dash-grid">
                <div class="panel">
                    <div class="dash-card__head">
                        <h2 class="dash-card__title">Payment methods</h2>
                        <span class="muted">Non-cancelled orders</span>
                    </div>
                    <?php if ($payments === []): ?>
                        <p class="muted">No payment data yet.</p>
                    <?php else: ?>
                        <ul class="bar-list">
                            <?php foreach ($payments as $p): ?>
                                <li class="bar-row">
                                    <div class="bar-row__top">
                                        <strong><?= e($p['label']) ?></strong>
                                        <span><?= (int) $p['count'] ?> orders (<?= (int) $p['pct'] ?>%) · <?= e(money((int) $p['revenue_cents'])) ?></span>
                                    </div>
                                    <div class="bar-track"><span style="width: <?= (int) $p['pct'] ?>%"></span></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <div class="panel">
                    <div class="dash-card__head">
                        <h2 class="dash-card__title">Top selling products</h2>
                        <span class="muted">By revenue</span>
                    </div>
                    <?php if ($topProducts === []): ?>
                        <p class="muted">No product sales yet.</p>
                    <?php else: ?>
                        <ul class="bar-list">
                            <?php foreach ($topProducts as $pr): ?>
                                <li class="bar-row tone-<?= e($pr['category']) ?>">
                                    <div class="bar-row__top">
                                        <strong><span class="swatch-dot" aria-hidden="true"></span><?= e($pr['name']) ?></strong>
                                        <span><?= (int) $pr['units'] ?> sold · <?= e(money((int) $pr['revenue_cents'])) ?></span>
                                    </div>
                                    <div class="bar-track"><span style="width: <?= (int) $pr['pct'] ?>%"></span></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <div class="panel">
                    <div class="dash-card__head">
                        <h2 class="dash-card__title">Orders by country</h2>
                        <span class="muted">Shipping destinations</span>
                    </div>
                    <?php if ($countries === []): ?>
                        <p class="muted">No shipping destinations yet.</p>
                    <?php else: ?>
                        <ul class="bar-list">
                            <?php foreach ($countries as $c): ?>
                                <li class="bar-row">
                                    <div class="bar-row__top">
                                        <strong><?= e($c['country']) ?></strong>
                                        <span><?= (int) $c['count'] ?> orders (<?= (int) $c['pct'] ?>%) · <?= e(money((int) $c['revenue_cents'])) ?></span>
                                    </div>
                                    <div class="bar-track"><span style="width: <?= (int) $c['pct'] ?>%"></span></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <div class="panel">
                    <div class="dash-card__head">
                        <h2 class="dash-card__title">Recent activity</h2>
                        <span class="muted">Orders &amp; messages</span>
                    </div>
                    <?php if ($activity === []): ?>
                        <p class="muted">Store activity will appear here as orders and messages arrive.</p>
                    <?php else: ?>
                        <ul class="activity-list">
                            <?php foreach ($activity as $ev): ?>
                                <li class="activity-item">
                                    <span class="activity-dot activity-dot--<?= e($ev['type']) ?>" aria-hidden="true"></span>
                                    <div class="activity-item__body">
                                        <button type="button" class="activity-item__title" data-jump-tab="<?= e($ev['target_tab']) ?>"><?= e($ev['title']) ?></button>
                                        <span class="muted"><?= e($ev['meta']) ?></span>
                                    </div>
                                    <div class="activity-item__right">
                                        <?php if ($ev['amount'] !== ''): ?><strong><?= e($ev['amount']) ?></strong><?php endif; ?>
                                        <span class="muted"><?= e(substr($ev['time'], 0, 16)) ?></span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ==================== ORDERS TAB ==================== -->
        <div class="admin-pane" data-pane="orders" hidden>
            <div class="toolbar panel">
                <div class="toolbar__search">
                    <label class="visually-hidden" for="order-search">Search orders</label>
                    <input id="order-search" type="search" placeholder="Search order #, customer, email, phone, tracking…" data-order-search>
                </div>
                <div class="toolbar__chips" role="group" aria-label="Filter by status">
                    <button type="button" class="chip is-active" data-order-status="all">All (<?= count($orders) ?>)</button>
                    <?php foreach ($statuses as $st): ?>
                        <button type="button" class="chip" data-order-status="<?= e($st->value) ?>"><?= e(ucfirst($st->value)) ?> (<?= (int) ($statusCounts[$st->value] ?? 0) ?>)</button>
                    <?php endforeach; ?>
                </div>
                <select class="toolbar__select" aria-label="Filter by payment method" data-order-payment>
                    <option value="all">All payments</option>
                    <?php foreach ((array) config('payment') as $pKey => $pMeta): ?>
                        <option value="<?= e($pKey) ?>"><?= e($pMeta['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($orders === []): ?>
                <div class="panel"><p class="admin__empty">No orders yet. Orders placed in the shop appear here.</p></div>
            <?php else: ?>
                <div class="panel panel--table">
                    <div class="table-wrap">
                        <table class="data-table" data-order-table>
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Payment &amp; Delivery</th>
                                    <th>Tracking</th>
                                    <th class="is-num">Total</th>
                                    <th>Status</th>
                                    <th class="is-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <?php
                                    $orderId = (int) $order['id'];
                                    $orderNo = order_number($orderId);
                                    $ordCur = (string) ($order['currency_code'] ?? 'USD');
                                    $ordRate = isset($order['exchange_rate']) && (float) $order['exchange_rate'] > 0 ? (float) $order['exchange_rate'] : null;
                                    $payLabel = $optionLabel('payment', (string) $order['payment']);
                                    $shipLabel = $optionLabel('shipping', (string) $order['delivery']);
                                    $trackPath = '/track?order=' . rawurlencode($orderNo) . '&email=' . rawurlencode((string) $order['customer_email']);
                                    $trackLink = $baseUrl . $trackPath;
                                    $mailSubject = "Update on your Blush and Bloom order {$orderNo}";
                                    $mailBody = "Hi {$order['customer_name']},\n\nYour order {$orderNo} is currently marked as " . ucfirst((string) $order['status']) . "."
                                        . (!empty($order['tracking_number']) ? "\nCourier: " . ($order['tracking_carrier'] ?: 'Courier') . "\nTracking number: {$order['tracking_number']}" : '')
                                        . "\n\nTrack your order anytime: {$trackLink}\n\nWarmly,\nBlush and Bloom";
                                    $mailtoHref = 'mailto:' . rawurlencode((string) $order['customer_email']) . '?subject=' . rawurlencode($mailSubject) . '&body=' . rawurlencode($mailBody);
                                    $searchBlob = strtolower(implode(' ', [
                                        $orderNo, $order['customer_name'], $order['customer_email'], $order['phone'],
                                        $order['city'], $order['country'], $order['tracking_number'] ?? '', $payLabel,
                                    ]));
                                    $itemCount = array_sum(array_column($order['items'], 'quantity'));
                                    $detailKey = 'order-' . $orderId;
                                    ?>
                                    <tr
                                        class="data-table__row"
                                        data-order-row
                                        data-row-id="<?= $detailKey ?>"
                                        data-status="<?= e($order['status']) ?>"
                                        data-payment="<?= e($order['payment']) ?>"
                                        data-search="<?= e($searchBlob) ?>"
                                    >
                                        <td>
                                            <strong class="cell-primary"><?= e($orderNo) ?></strong>
                                            <span class="cell-sub"><?= e(substr((string) $order['created_at'], 0, 10)) ?> · <?= (int) $itemCount ?> item<?= $itemCount === 1 ? '' : 's' ?></span>
                                        </td>
                                        <td>
                                            <div class="cell-title-row">
                                                <strong class="cell-primary"><?= e($order['customer_name']) ?></strong>
                                                <?php if ((int) ($order['customer_order_count'] ?? 1) >= 2): ?>
                                                    <span class="tag-pill">Repeat</span>
                                                <?php endif; ?>
                                                <?php if (!empty($order['linked_messages'])): ?>
                                                    <span class="tag-pill tag-pill--msg"><?= count($order['linked_messages']) ?> msg</span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="cell-sub"><?= e($order['city']) ?><?= $order['country'] !== '' ? ', ' . e($order['country']) : '' ?></span>
                                        </td>
                                        <td>
                                            <span class="cell-primary"><?= e($payLabel) ?></span>
                                            <span class="cell-sub"><?= e($shipLabel) ?></span>
                                        </td>
                                        <td>
                                            <?php if (!empty($order['tracking_number'])): ?>
                                                <code class="tracking-code"><?= e($order['tracking_number']) ?></code>
                                                <span class="cell-sub"><?= e($order['tracking_carrier'] ?: 'Courier') ?></span>
                                            <?php else: ?>
                                                <span class="muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="is-num">
                                            <strong class="cell-primary"><?= e(money((int) $order['total_cents'], $ordCur, $ordRate)) ?></strong>
                                            <span class="cell-sub"><?= e($ordCur) ?></span>
                                        </td>
                                        <td>
                                            <span class="badge badge--<?= e($order['status']) ?>"><?= e(ucfirst($order['status'])) ?></span>
                                        </td>
                                        <td class="is-end">
                                            <div class="row-actions">
                                                <a class="btn btn-quiet btn-xs" href="<?= e($trackPath) ?>" target="_blank" rel="noopener">Track</a>
                                                <button class="btn btn-ink btn-xs" type="button" aria-expanded="false" data-row-toggle="<?= $detailKey ?>">Manage</button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr class="data-table__detail" data-detail-for="<?= $detailKey ?>" hidden>
                                        <td colspan="7">
                                            <div class="detail-drawer">
                                                <div class="detail-grid detail-grid--3">
                                                    <div class="detail-block">
                                                        <h3>Items</h3>
                                                        <table class="sub-table">
                                                            <thead>
                                                                <tr><th>Product</th><th class="is-num">Qty</th><th class="is-num">Amount</th></tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php foreach ($order['items'] as $item): ?>
                                                                    <tr>
                                                                        <td><?= e($item['product_name']) ?></td>
                                                                        <td class="is-num"><?= (int) $item['quantity'] ?></td>
                                                                        <td class="is-num"><?= e(money((int) $item['unit_price_cents'] * (int) $item['quantity'], $ordCur, $ordRate)) ?></td>
                                                                    </tr>
                                                                <?php endforeach; ?>
                                                            </tbody>
                                                        </table>
                                                        <div class="detail-summary">
                                                            <span>Subtotal <?= e(money((int) $order['subtotal_cents'], $ordCur, $ordRate)) ?></span>
                                                            <span>Shipping <?= (int) $order['shipping_cents'] === 0 ? 'Free' : e(money((int) $order['shipping_cents'], $ordCur, $ordRate)) ?> (<?= e($shipLabel) ?>)</span>
                                                            <span>Placed <?= e($order['created_at']) ?> UTC</span>
                                                        </div>
                                                        <?php if ($order['notes'] !== ''): ?>
                                                            <p class="order__note-box"><strong>Customer note:</strong> <?= e($order['notes']) ?></p>
                                                        <?php endif; ?>
                                                    </div>

                                                    <div class="detail-block">
                                                        <h3>Customer &amp; shipping</h3>
                                                        <div class="detail-copy">
                                                            <p>
                                                                <strong><?= e($order['customer_name']) ?></strong><br>
                                                                <a href="mailto:<?= e($order['customer_email']) ?>"><?= e($order['customer_email']) ?></a><br>
                                                                <?php if ($order['phone'] !== ''): ?><a href="tel:<?= e(preg_replace('#\s+#', '', (string) $order['phone'])) ?>"><?= e($order['phone']) ?></a><?php endif; ?>
                                                            </p>
                                                            <?php if ($order['address'] !== ''): ?>
                                                                <p>
                                                                    <?= e($order['address']) ?><br>
                                                                    <?= e($order['city']) ?><?= $order['postcode'] !== '' ? ', ' . e($order['postcode']) : '' ?><br>
                                                                    <?= e($order['country']) ?>
                                                                </p>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="detail-links">
                                                            <a class="btn btn-quiet btn-sm" href="<?= e($trackPath) ?>" target="_blank" rel="noopener">Open tracking page</a>
                                                        </div>
                                                    </div>

                                                    <div class="detail-block">
                                                        <h3>Fulfillment &amp; tracking</h3>
                                                        <form method="post" action="/admin/orders/status" class="fulfill-form">
                                                            <?= $this->csrfField() ?>
                                                            <input type="hidden" name="id" value="<?= $orderId ?>">
                                                            <label>
                                                                <span>Status</span>
                                                                <select name="status">
                                                                    <?php foreach ($statuses as $status): ?>
                                                                        <option value="<?= e($status->value) ?>"<?= $status->value === $order['status'] ? ' selected' : '' ?>><?= e(ucfirst($status->value)) ?></option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </label>
                                                            <label>
                                                                <span>Courier</span>
                                                                <input type="text" name="tracking_carrier" maxlength="60" placeholder="e.g. J&amp;T Express, LBC, DHL" value="<?= e(($order['tracking_carrier'] ?? '') !== '' ? $order['tracking_carrier'] : $defaultCarrier) ?>">
                                                            </label>
                                                            <label>
                                                                <span>Tracking number</span>
                                                                <input type="text" name="tracking_number" maxlength="80" placeholder="Enter tracking #" value="<?= e($order['tracking_number'] ?? '') ?>">
                                                            </label>
                                                            <label>
                                                                <span>Internal note</span>
                                                                <input type="text" name="admin_note" maxlength="300" placeholder="Private admin note" value="<?= e($order['admin_note'] ?? '') ?>">
                                                            </label>
                                                            <button class="btn btn-bloom btn-sm" type="submit">Save order</button>
                                                        </form>
                                                    </div>
                                                </div>

                                                <?php if (!empty($order['linked_messages'])): ?>
                                                    <div class="linked-box">
                                                        <h4>Linked support messages (<?= count($order['linked_messages']) ?>)</h4>
                                                        <?php foreach ($order['linked_messages'] as $lm): ?>
                                                            <div class="linked-msg">
                                                                <span class="badge badge--<?= e($lm['status'] ?? 'open') ?>"><?= e(ucfirst((string) ($lm['status'] ?? 'open'))) ?></span>
                                                                <span><?= e(mb_strimwidth((string) $lm['body'], 0, 120, '…')) ?></span>
                                                                <button type="button" class="link-plain" data-jump-tab="inbox">Open in inbox</button>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>

                                                <div class="order__actions">
                                                    <div class="order__actions-left">
                                                        <a class="btn btn-quiet btn-sm" href="<?= e($mailtoHref) ?>" title="Opens your email app pre-filled with this order's status and tracking link">Draft status email</a>
                                                        <a class="btn btn-quiet btn-sm" href="/admin/orders/<?= $orderId ?>/slip" target="_blank" rel="noopener">Print packing slip</a>
                                                    </div>
                                                    <form method="post" action="/admin/orders/delete" data-confirm="Delete order <?= e($orderNo) ?>? This cannot be undone.">
                                                        <?= $this->csrfField() ?>
                                                        <input type="hidden" name="id" value="<?= $orderId ?>">
                                                        <button class="btn btn-danger btn-sm" type="submit">Delete order</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
            <p class="admin__empty" data-order-empty hidden>No orders match your current search or filters.</p>
        </div>

        <!-- ==================== CUSTOMERS TAB ==================== -->
        <div class="admin-pane" data-pane="customers" hidden>
            <div class="toolbar panel">
                <div class="toolbar__search">
                    <label class="visually-hidden" for="customer-search">Search customers</label>
                    <input id="customer-search" type="search" placeholder="Search customer name, email, phone, location…" data-customer-search>
                </div>
                <div class="toolbar__chips" role="group" aria-label="Filter customers">
                    <button type="button" class="chip is-active" data-customer-filter="all">All (<?= count($customers) ?>)</button>
                    <button type="button" class="chip" data-customer-filter="repeat">Repeat buyers (<?= (int) $kpis['repeat_buyers'] ?>)</button>
                    <button type="button" class="chip" data-customer-filter="buyers">Buyers (<?= (int) $kpis['unique_buyers'] ?>)</button>
                    <button type="button" class="chip" data-customer-filter="leads">Contact leads</button>
                </div>
            </div>

            <?php if ($customers === []): ?>
                <div class="panel"><p class="admin__empty">No customers yet. Profiles are automatically built from checkout orders and contact messages.</p></div>
            <?php else: ?>
                <div class="panel panel--table">
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Contact</th>
                                    <th>Location</th>
                                    <th class="is-num">Orders</th>
                                    <th class="is-num">Total spend</th>
                                    <th class="is-num">Messages</th>
                                    <th>Type</th>
                                    <th class="is-end">Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($customers as $cIdx => $cust): ?>
                                    <?php
                                    $seg = $cust['order_count'] >= 2 ? 'repeat' : ($cust['order_count'] === 1 ? 'buyer' : 'lead');
                                    $cSearch = strtolower(implode(' ', [$cust['name'], $cust['email'], $cust['phone'], $cust['location']]));
                                    $detailKey = 'cust-' . $cIdx;
                                    ?>
                                    <tr
                                        class="data-table__row"
                                        data-customer-row
                                        data-row-id="<?= $detailKey ?>"
                                        data-segment="<?= $seg ?>"
                                        data-search="<?= e($cSearch) ?>"
                                    >
                                        <td>
                                            <div class="customer-cell">
                                                <span class="customer-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($cust['name'], 0, 1))) ?></span>
                                                <div>
                                                    <strong class="cell-primary"><?= e($cust['name']) ?></strong>
                                                    <span class="cell-sub">Last active <?= e(substr($cust['last_activity'], 0, 10)) ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <a class="cell-primary cell-link" href="mailto:<?= e($cust['email']) ?>"><?= e($cust['email']) ?></a>
                                            <?php if ($cust['phone'] !== ''): ?>
                                                <span class="cell-sub"><?= e($cust['phone']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $locParts = array_map('trim', explode(',', $cust['location'], 2));
                                            ?>
                                            <?php if ($cust['location'] !== ''): ?>
                                                <span class="cell-primary cell-clip"><?= e($locParts[0]) ?></span>
                                                <?php if (isset($locParts[1]) && $locParts[1] !== ''): ?>
                                                    <span class="cell-sub cell-clip"><?= e($locParts[1]) ?></span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="is-num"><strong><?= (int) $cust['order_count'] ?></strong></td>
                                        <td class="is-num"><strong><?= e(money((int) $cust['total_spend_cents'])) ?></strong></td>
                                        <td class="is-num"><?= count($cust['messages']) ?></td>
                                        <td>
                                            <span class="badge badge--<?= $seg === 'repeat' ? 'paid' : ($seg === 'buyer' ? 'shipped' : 'pending') ?>">
                                                <?= $seg === 'repeat' ? 'Returning' : ($seg === 'buyer' ? 'Customer' : 'Lead') ?>
                                            </span>
                                        </td>
                                        <td class="is-end">
                                            <button class="btn btn-quiet btn-xs" type="button" aria-expanded="false" data-row-toggle="<?= $detailKey ?>">View</button>
                                        </td>
                                    </tr>
                                    <tr class="data-table__detail" data-detail-for="<?= $detailKey ?>" hidden>
                                        <td colspan="8">
                                            <div class="detail-drawer">
                                                <div class="detail-grid detail-grid--2">
                                                    <div class="detail-block">
                                                        <h3>Orders (<?= count($cust['orders']) ?>)</h3>
                                                        <?php if ($cust['orders'] === []): ?>
                                                            <p class="muted">No orders placed yet.</p>
                                                        <?php else: ?>
                                                            <table class="sub-table">
                                                                <thead>
                                                                    <tr><th>Order</th><th>Status</th><th class="is-num">Total</th><th>Date</th><th class="is-end">Track</th></tr>
                                                                </thead>
                                                                <tbody>
                                                                    <?php foreach ($cust['orders'] as $co): ?>
                                                                        <?php
                                                                        $coNo = order_number((int) $co['id']);
                                                                        $coCur = (string) ($co['currency_code'] ?? 'USD');
                                                                        $coRate = isset($co['exchange_rate']) && (float) $co['exchange_rate'] > 0 ? (float) $co['exchange_rate'] : null;
                                                                        $coTrack = '/track?order=' . rawurlencode($coNo) . '&email=' . rawurlencode((string) $co['customer_email']);
                                                                        ?>
                                                                        <tr>
                                                                            <td><strong><?= e($coNo) ?></strong></td>
                                                                            <td><span class="badge badge--<?= e($co['status']) ?>"><?= e(ucfirst((string) $co['status'])) ?></span></td>
                                                                            <td class="is-num"><?= e(money((int) $co['total_cents'], $coCur, $coRate)) ?></td>
                                                                            <td class="muted"><?= e(substr((string) $co['created_at'], 0, 10)) ?></td>
                                                                            <td class="is-end"><a class="link-plain" href="<?= e($coTrack) ?>" target="_blank" rel="noopener">Open</a></td>
                                                                        </tr>
                                                                    <?php endforeach; ?>
                                                                </tbody>
                                                            </table>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="detail-block">
                                                        <h3>Contact messages (<?= count($cust['messages']) ?>)</h3>
                                                        <?php if ($cust['messages'] === []): ?>
                                                            <p class="muted">No messages sent.</p>
                                                        <?php else: ?>
                                                            <table class="sub-table">
                                                                <thead>
                                                                    <tr><th>Status</th><th>Message</th><th>Date</th></tr>
                                                                </thead>
                                                                <tbody>
                                                                    <?php foreach ($cust['messages'] as $cm): ?>
                                                                        <tr>
                                                                            <td><span class="badge badge--<?= e($cm['status'] ?? 'open') ?>"><?= e(ucfirst((string) ($cm['status'] ?? 'open'))) ?></span></td>
                                                                            <td><?= e(mb_strimwidth((string) $cm['body'], 0, 95, '…')) ?></td>
                                                                            <td class="muted"><?= e(substr((string) $cm['created_at'], 0, 10)) ?></td>
                                                                        </tr>
                                                                    <?php endforeach; ?>
                                                                </tbody>
                                                            </table>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="order__actions">
                                                    <div class="order__actions-left">
                                                        <a class="btn btn-quiet btn-sm" href="mailto:<?= e($cust['email']) ?>">Email <?= e($cust['name']) ?></a>
                                                        <?php if ($cust['phone'] !== ''): ?>
                                                            <a class="btn btn-quiet btn-sm" href="tel:<?= e(preg_replace('#\s+#', '', $cust['phone'])) ?>">Call <?= e($cust['phone']) ?></a>
                                                        <?php endif; ?>
                                                    </div>
                                                    <span class="muted">Last activity <?= e($cust['last_activity']) ?> UTC</span>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
            <p class="admin__empty" data-customer-empty hidden>No customers match your filter.</p>
        </div>

        <!-- ==================== SUPPORT INBOX TAB ==================== -->
        <div class="admin-pane" data-pane="inbox" hidden>
            <div class="toolbar panel">
                <div class="toolbar__search">
                    <label class="visually-hidden" for="inbox-search">Search messages</label>
                    <input id="inbox-search" type="search" placeholder="Search sender, email, order #, or message…" data-inbox-search>
                </div>
                <div class="toolbar__chips" role="group" aria-label="Filter messages by status">
                    <button type="button" class="chip is-active" data-inbox-status="all">All (<?= count($messages) ?>)</button>
                    <button type="button" class="chip" data-inbox-status="open">Open (<?= (int) $kpis['open_messages'] ?>)</button>
                    <button type="button" class="chip" data-inbox-status="replied">Replied (<?= (int) $kpis['replied_messages'] ?>)</button>
                    <button type="button" class="chip" data-inbox-status="resolved">Resolved (<?= (int) $kpis['resolved_messages'] ?>)</button>
                </div>
            </div>

            <?php if ($messages === []): ?>
                <div class="panel"><p class="admin__empty">No messages yet. Inquiries submitted on the Contact page appear here automatically linked to customer orders.</p></div>
            <?php else: ?>
                <div class="panel panel--table">
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Sender</th>
                                    <th>Topic &amp; Order</th>
                                    <th>Message</th>
                                    <th>Received</th>
                                    <th>Status</th>
                                    <th class="is-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($messages as $message): ?>
                                    <?php
                                    $msgId = (int) $message['id'];
                                    $mStatus = (string) ($message['status'] ?? 'open');
                                    $topicKey = (string) ($message['topic'] ?? 'general');
                                    $topicLabel = $topics[$topicKey] ?? ucfirst($topicKey);
                                    $linkedOrder = $message['linked_order'] ?? null;
                                    $custOrders = $message['customer_orders'] ?? [];
                                    $replySubject = 'Re: ' . ($message['order_ref'] ? '[' . $message['order_ref'] . '] ' : '') . $topicLabel . ' — Blush and Bloom';
                                    $replyDraft = (string) ($message['admin_reply'] ?? '');
                                    $mSearch = strtolower(implode(' ', [
                                        $message['name'], $message['email'], $message['order_ref'] ?? '', $topicLabel, $message['body'],
                                    ]));
                                    $detailKey = 'msg-' . $msgId;
                                    ?>
                                    <tr
                                        class="data-table__row"
                                        data-inbox-row
                                        data-row-id="<?= $detailKey ?>"
                                        data-status="<?= e($mStatus) ?>"
                                        data-search="<?= e($mSearch) ?>"
                                    >
                                        <td>
                                            <strong class="cell-primary"><?= e($message['name']) ?></strong>
                                            <span class="cell-sub"><?= e($message['email']) ?></span>
                                        </td>
                                        <td>
                                            <div class="cell-title-row">
                                                <span class="tag-pill"><?= e($topicLabel) ?></span>
                                                <?php if (!empty($message['order_ref'])): ?>
                                                    <span class="tag-pill tag-pill--order"><?= e($message['order_ref']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($custOrders !== []): ?>
                                                <span class="cell-sub"><?= count($custOrders) ?> order<?= count($custOrders) === 1 ? '' : 's' ?> on file</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="cell-msg"><?= e(mb_strimwidth((string) $message['body'], 0, 90, '…')) ?></td>
                                        <td class="muted"><?= e(substr((string) $message['created_at'], 0, 16)) ?></td>
                                        <td><span class="badge badge--<?= e($mStatus) ?>"><?= e(ucfirst($mStatus)) ?></span></td>
                                        <td class="is-end">
                                            <button class="btn btn-ink btn-xs" type="button" aria-expanded="false" data-row-toggle="<?= $detailKey ?>">Reply</button>
                                        </td>
                                    </tr>
                                    <tr class="data-table__detail" data-detail-for="<?= $detailKey ?>" hidden>
                                        <td colspan="6">
                                            <div class="detail-drawer">
                                                <?php if ($linkedOrder !== null || $custOrders !== []): ?>
                                                    <div class="ticket__context">
                                                        <?php if ($linkedOrder !== null): ?>
                                                            <?php
                                                            $loNo = order_number((int) $linkedOrder['id']);
                                                            $loCur = (string) ($linkedOrder['currency_code'] ?? 'USD');
                                                            $loRate = isset($linkedOrder['exchange_rate']) && (float) $linkedOrder['exchange_rate'] > 0 ? (float) $linkedOrder['exchange_rate'] : null;
                                                            $loTrack = '/track?order=' . rawurlencode($loNo) . '&email=' . rawurlencode((string) $linkedOrder['customer_email']);
                                                            ?>
                                                            <span><strong>Matched order:</strong> <?= e($loNo) ?> · <?= e(ucfirst((string) $linkedOrder['status'])) ?> · <?= e(money((int) $linkedOrder['total_cents'], $loCur, $loRate)) ?></span>
                                                            <a class="link-plain" href="<?= e($loTrack) ?>" target="_blank" rel="noopener">Open tracking</a>
                                                        <?php endif; ?>
                                                        <?php if ($custOrders !== []): ?>
                                                            <span class="muted">Customer history: <?= count($custOrders) ?> order<?= count($custOrders) === 1 ? '' : 's' ?> (<?= e(implode(', ', array_map(static fn (array $o): string => order_number((int) $o['id']), array_slice($custOrders, 0, 4)))) ?>)</span>
                                                        <?php endif; ?>
                                                        <button type="button" class="link-plain" data-jump-order="<?= e($message['email']) ?>">Filter in Orders</button>
                                                    </div>
                                                <?php endif; ?>

                                                <p class="ticket__body"><?= nl2br(e($message['body'])) ?></p>

                                                <form method="post" action="/admin/messages/reply" class="ticket__reply" data-ticket-form data-email="<?= e($message['email']) ?>" data-subject="<?= e($replySubject) ?>">
                                                    <?= $this->csrfField() ?>
                                                    <input type="hidden" name="id" value="<?= $msgId ?>">
                                                    <label class="visually-hidden" for="reply-<?= $msgId ?>">Reply / note</label>
                                                    <textarea id="reply-<?= $msgId ?>" name="admin_reply" rows="3" placeholder="Write a response or log your reply…" data-reply-text><?= e($replyDraft) ?></textarea>
                                                    <div class="order__actions">
                                                        <div class="ticket__actions">
                                                            <select name="status" aria-label="Ticket status">
                                                                <option value="open"<?= $mStatus === 'open' ? ' selected' : '' ?>>Open</option>
                                                                <option value="replied"<?= $mStatus === 'replied' ? ' selected' : '' ?>>Replied</option>
                                                                <option value="resolved"<?= $mStatus === 'resolved' ? ' selected' : '' ?>>Resolved</option>
                                                            </select>
                                                            <button class="btn btn-bloom btn-sm" type="submit">Save ticket</button>
                                                            <a class="btn btn-quiet btn-sm" href="mailto:<?= e(rawurlencode((string) $message['email'])) ?>?subject=<?= e(rawurlencode($replySubject)) ?>&amp;body=<?= e(rawurlencode($replyDraft)) ?>" data-mailto-btn>Send via Email app</a>
                                                            <?php if (!empty($message['replied_at'])): ?>
                                                                <span class="muted">Updated <?= e($message['replied_at']) ?> UTC</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </form>

                                                <div class="order__actions">
                                                    <form method="post" action="/admin/messages/delete" data-confirm="Delete this message?">
                                                        <?= $this->csrfField() ?>
                                                        <input type="hidden" name="id" value="<?= $msgId ?>">
                                                        <button class="btn btn-danger btn-sm" type="submit">Delete message</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
            <p class="admin__empty" data-inbox-empty hidden>No messages match your filter.</p>
        </div>

        <!-- ==================== INTEGRATIONS TAB ==================== -->
        <div class="admin-pane" data-pane="integrations" hidden>
            <div class="dash-grid">
                <div class="panel">
                    <div class="dash-card__head">
                        <h2 class="dash-card__title">Webhook notifications</h2>
                        <span class="badge <?= $webhookUrl !== '' ? 'badge--paid' : 'badge--pending' ?>"><?= $webhookUrl !== '' ? 'Connected' : 'Not set' ?></span>
                    </div>
                    <p class="muted" style="margin-bottom:1.1rem">Get instant alerts in Discord, Slack, or any custom JSON endpoint whenever an order is placed or a customer sends a message.</p>
                    <form method="post" action="/admin/integrations" class="fields fields--one">
                        <?= $this->csrfField() ?>
                        <div class="field">
                            <label for="int-webhook">Webhook URL</label>
                            <input id="int-webhook" name="webhook_url" type="url" placeholder="https://discord.com/api/webhooks/… or https://hooks.slack.com/…" value="<?= e($webhookUrl) ?>">
                        </div>
                        <div class="check-row">
                            <label><input type="checkbox" name="webhook_on_order" value="1"<?= $webhookOnOrder ? ' checked' : '' ?>> Notify on new order</label>
                            <label><input type="checkbox" name="webhook_on_message" value="1"<?= $webhookOnMsg ? ' checked' : '' ?>> Notify on new contact message</label>
                        </div>
                        <div class="field">
                            <label for="int-carrier">Default shipping courier</label>
                            <input id="int-carrier" name="default_carrier" type="text" maxlength="60" placeholder="e.g. J&amp;T Express, LBC, GrabExpress" value="<?= e($defaultCarrier) ?>">
                        </div>
                        <div class="field">
                            <label for="int-notice">Order tracker notice <span class="field__opt">optional</span></label>
                            <input id="int-notice" name="store_notice" type="text" maxlength="240" placeholder="Shown on /track (e.g. Same-day dispatch before 2pm PHT)" value="<?= e($storeNotice) ?>">
                        </div>
                        <div class="order__actions-left">
                            <button class="btn btn-bloom btn-sm" type="submit">Save settings</button>
                            <button class="btn btn-quiet btn-sm" type="submit" formaction="/admin/integrations/test-webhook">Send test webhook</button>
                        </div>
                    </form>
                </div>

                <div class="panel int-stack">
                    <div>
                        <div class="dash-card__head">
                            <h2 class="dash-card__title">Order tracker</h2>
                            <span class="badge badge--paid">Active</span>
                        </div>
                        <p class="muted">Customers can look up live order status and courier tracking at <code>/track</code> using their order number and email.</p>
                        <div class="order__actions-left" style="margin-top:.85rem">
                            <a class="btn btn-ink btn-sm" href="/track" target="_blank" rel="noopener">Open /track portal</a>
                        </div>
                    </div>

                    <hr class="int-divider">

                    <div>
                        <div class="dash-card__head">
                            <h2 class="dash-card__title">Data exports</h2>
                            <span class="badge badge--shipped">CSV</span>
                        </div>
                        <p class="muted">Download Excel-ready CSV snapshots for bookkeeping, fulfillment labels, or email campaigns.</p>
                        <div class="order__actions-left" style="margin-top:.85rem">
                            <a class="btn btn-quiet btn-sm" href="/admin/export/orders.csv">Orders CSV (<?= count($orders) ?>)</a>
                            <a class="btn btn-quiet btn-sm" href="/admin/export/customers.csv">Customers CSV (<?= count($customers) ?>)</a>
                        </div>
                    </div>

                    <hr class="int-divider">

                    <div>
                        <div class="dash-card__head">
                            <h2 class="dash-card__title">Active store services</h2>
                        </div>
                        <dl class="diag-list">
                            <div><dt>Support email</dt><dd><?= e((string) config('email')) ?></dd></div>
                            <div><dt>Payment options</dt><dd><?= e(implode(', ', array_column((array) config('payment'), 'label'))) ?></dd></div>
                            <div><dt>IP geolocation</dt><dd><?= e($currency['country_name'] ?: 'Fallback') ?> → <?= e($currency['code']) ?> (<?= e($currency['symbol']) ?>)</dd></div>
                            <div><dt>Location dataset</dt><dd>250 countries · 134,472 cities · SVG flags</dd></div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>
