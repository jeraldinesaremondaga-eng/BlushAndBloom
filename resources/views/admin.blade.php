@extends('layouts.app')

@section('content')
@php
    $kpis = $analytics['kpis'];
    $payments = $analytics['payments'];
    $countries = $analytics['countries'];
    $topProducts = $analytics['top_products'];
    $activity = $analytics['activity'];
    $statusCounts = $kpis['status_counts'];
    $optionLabel = static fn (string $group, string $key): string => (string) config("shop.{$group}.{$key}.label", ucfirst($key));
    $defaultCarrier = $settings['default_carrier'] ?? '';
    $webhookUrl = $settings['webhook_url'] ?? '';
    $webhookOnOrder = ($settings['webhook_on_order'] ?? '1') === '1';
    $webhookOnMsg = ($settings['webhook_on_message'] ?? '1') === '1';
    $storeNotice = $settings['store_notice'] ?? '';
@endphp
<section class="page-head page-head--compact admin-head">
    <div class="container">
        <div class="admin-head__row">
            <div>
                <p class="admin-head__eyebrow">Store operations</p>
                <h1 class="page-head__title">Admin dashboard</h1>
            </div>
            <div class="admin-head__actions">
                <a class="btn btn-quiet btn-sm" href="{{ route('track.show') }}" target="_blank" rel="noopener">Order tracker</a>
                <a class="btn btn-quiet btn-sm" href="{{ route('admin.export.orders') }}">Export orders CSV</a>
                <a class="btn btn-ink btn-sm" href="{{ route('admin.export.customers') }}">Export customers CSV</a>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <span class="kpi-card__label">Revenue (confirmed)</span>
                <strong class="kpi-card__val">{{ money((int) $kpis['revenue_cents']) }}</strong>
                <span class="kpi-card__sub">Avg. order {{ money((int) $kpis['avg_order_cents']) }}</span>
            </div>
            <div class="kpi-card{{ ($statusCounts['pending'] + $kpis['open_messages']) > 0 ? ' kpi-card--accent' : '' }}">
                <span class="kpi-card__label">Needs attention</span>
                <strong class="kpi-card__val">{{ (int) $statusCounts['pending'] + (int) $kpis['open_messages'] }}</strong>
                <span class="kpi-card__sub">{{ (int) $statusCounts['pending'] }} pending orders · {{ (int) $kpis['open_messages'] }} open messages</span>
            </div>
            <div class="kpi-card">
                <span class="kpi-card__label">Total orders</span>
                <strong class="kpi-card__val">{{ (int) $kpis['total_orders'] }}</strong>
                <span class="kpi-card__sub">{{ (int) $statusCounts['paid'] }} paid · {{ (int) $statusCounts['shipped'] }} shipped · {{ (int) $statusCounts['delivered'] }} delivered</span>
            </div>
            <div class="kpi-card">
                <span class="kpi-card__label">Customers</span>
                <strong class="kpi-card__val">{{ (int) $kpis['unique_customers'] }}</strong>
                <span class="kpi-card__sub">{{ (int) $kpis['unique_buyers'] }} buyers · {{ (int) $kpis['repeat_buyers'] }} repeat ({{ (int) $kpis['repeat_rate'] }}%)</span>
            </div>
            <div class="kpi-card">
                <span class="kpi-card__label">Support inbox</span>
                <strong class="kpi-card__val">{{ (int) $kpis['open_messages'] }} <small>open</small></strong>
                <span class="kpi-card__sub">{{ (int) $kpis['replied_messages'] }} replied · {{ (int) $kpis['resolved_messages'] }} resolved</span>
            </div>
            <div class="kpi-card">
                <span class="kpi-card__label">Active currency</span>
                <strong class="kpi-card__val">{{ $currency['symbol'] }} {{ $currency['code'] }}</strong>
                <span class="kpi-card__sub">1 USD = {{ number_format((float) $currency['rate'], 2) }} {{ $currency['code'] }}</span>
            </div>
        </div>

        <nav class="admin-tabs" role="tablist" aria-label="Admin sections" data-admin-tabs>
            <button class="admin-tab is-active" type="button" role="tab" aria-selected="true" data-tab="overview">Overview</button>
            <button class="admin-tab" type="button" role="tab" aria-selected="false" data-tab="orders">
                Orders <span class="admin-tab__count">{{ count($orders) }}</span>
            </button>
            <button class="admin-tab" type="button" role="tab" aria-selected="false" data-tab="products">
                Products <span class="admin-tab__count">{{ count($products) }}</span>
            </button>
            <button class="admin-tab" type="button" role="tab" aria-selected="false" data-tab="customers">
                Customers <span class="admin-tab__count">{{ count($customers) }}</span>
            </button>
            <button class="admin-tab" type="button" role="tab" aria-selected="false" data-tab="inbox">
                Support inbox <span class="admin-tab__count{{ $kpis['open_messages'] > 0 ? ' is-alert' : '' }}">{{ (int) $kpis['open_messages'] }}</span>
            </button>
            <button class="admin-tab" type="button" role="tab" aria-selected="false" data-tab="integrations">Integrations</button>
        </nav>
    </div>
</section>

<section class="section section--flush">
    <div class="container admin-wrap" data-admin-root>

        <div class="admin-pane" data-pane="overview">
            <div class="panel">
                <div class="dash-card__head">
                    <h2 class="dash-card__title">Order fulfillment pipeline</h2>
                    <span class="muted">{{ (int) $kpis['total_orders'] }} total orders</span>
                </div>
                @php $pipelineTotal = max(1, (int) $kpis['total_orders']); @endphp
                <div class="pipeline-bar" aria-label="Order status distribution">
                    @foreach (['pending', 'paid', 'shipped', 'delivered', 'cancelled'] as $st)
                        @php $cnt = (int) ($statusCounts[$st] ?? 0); @endphp
                        @continue($cnt === 0)
                        <span class="pipeline-bar__seg pipeline-bar__seg--{{ $st }}" style="width: {{ round(($cnt / $pipelineTotal) * 100, 2) }}%" title="{{ ucfirst($st) }}: {{ $cnt }}"></span>
                    @endforeach
                </div>
                <div class="pipeline-legend">
                    @foreach (['pending', 'paid', 'shipped', 'delivered', 'cancelled'] as $st)
                        <button type="button" class="pipeline-pill" data-jump-status="{{ $st }}">
                            <span class="badge badge--{{ $st }}">{{ ucfirst($st) }}</span>
                            <strong>{{ (int) ($statusCounts[$st] ?? 0) }}</strong>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="dash-grid">
                <div class="panel">
                    <div class="dash-card__head">
                        <h2 class="dash-card__title">Payment methods</h2>
                        <span class="muted">Non-cancelled orders</span>
                    </div>
                    @if ($payments === [])
                        <p class="muted">No payment data yet.</p>
                    @else
                        <ul class="bar-list">
                            @foreach ($payments as $p)
                                <li class="bar-row">
                                    <div class="bar-row__top">
                                        <strong>{{ $p['label'] }}</strong>
                                        <span>{{ (int) $p['count'] }} orders ({{ (int) $p['pct'] }}%) · {{ money((int) $p['revenue_cents']) }}</span>
                                    </div>
                                    <div class="bar-track"><span style="width: {{ (int) $p['pct'] }}%"></span></div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="panel">
                    <div class="dash-card__head">
                        <h2 class="dash-card__title">Top selling products</h2>
                        <span class="muted">By revenue</span>
                    </div>
                    @if ($topProducts === [])
                        <p class="muted">No product sales yet.</p>
                    @else
                        <ul class="bar-list">
                            @foreach ($topProducts as $pr)
                                <li class="bar-row tone-{{ $pr['category'] }}">
                                    <div class="bar-row__top">
                                        <strong><span class="swatch-dot" aria-hidden="true"></span>{{ $pr['name'] }}</strong>
                                        <span>{{ (int) $pr['units'] }} sold · {{ money((int) $pr['revenue_cents']) }}</span>
                                    </div>
                                    <div class="bar-track"><span style="width: {{ (int) $pr['pct'] }}%"></span></div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="panel">
                    <div class="dash-card__head">
                        <h2 class="dash-card__title">Orders by country</h2>
                        <span class="muted">Shipping destinations</span>
                    </div>
                    @if ($countries === [])
                        <p class="muted">No shipping destinations yet.</p>
                    @else
                        <ul class="bar-list">
                            @foreach ($countries as $c)
                                <li class="bar-row">
                                    <div class="bar-row__top">
                                        <strong>{{ $c['country'] }}</strong>
                                        <span>{{ (int) $c['count'] }} orders ({{ (int) $c['pct'] }}%) · {{ money((int) $c['revenue_cents']) }}</span>
                                    </div>
                                    <div class="bar-track"><span style="width: {{ (int) $c['pct'] }}%"></span></div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="panel">
                    <div class="dash-card__head">
                        <h2 class="dash-card__title">Recent activity</h2>
                        <span class="muted">Orders &amp; messages</span>
                    </div>
                    @if ($activity === [])
                        <p class="muted">Store activity will appear here as orders and messages arrive.</p>
                    @else
                        <ul class="activity-list">
                            @foreach ($activity as $ev)
                                <li class="activity-item">
                                    <span class="activity-dot activity-dot--{{ $ev['type'] }}" aria-hidden="true"></span>
                                    <div class="activity-item__body">
                                        <button type="button" class="activity-item__title" data-jump-tab="{{ $ev['target_tab'] }}">{{ $ev['title'] }}</button>
                                        <span class="muted">{{ $ev['meta'] }}</span>
                                    </div>
                                    <div class="activity-item__right">
                                        @if ($ev['amount'] !== '')<strong>{{ $ev['amount'] }}</strong>@endif
                                        <span class="muted">{{ substr($ev['time'], 0, 16) }}</span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>

        <div class="admin-pane" data-pane="orders" hidden>
            <div class="toolbar panel">
                <div class="toolbar__search">
                    <label class="visually-hidden" for="order-search">Search orders</label>
                    <input id="order-search" type="search" placeholder="Search order #, customer, email, phone, tracking…" data-order-search>
                </div>
                <div class="toolbar__chips" role="group" aria-label="Filter by status">
                    <button type="button" class="chip is-active" data-order-status="all">All ({{ count($orders) }})</button>
                    @foreach ($statuses as $st)
                        <button type="button" class="chip" data-order-status="{{ $st->value }}">{{ ucfirst($st->value) }} ({{ (int) ($statusCounts[$st->value] ?? 0) }})</button>
                    @endforeach
                </div>
                <select class="toolbar__select" aria-label="Filter by payment method" data-order-payment>
                    <option value="all">All payments</option>
                    @foreach ((array) config('shop.payment') as $pKey => $pMeta)
                        <option value="{{ $pKey }}">{{ $pMeta['label'] }}</option>
                    @endforeach
                </select>
            </div>

            @if ($orders === [])
                <div class="panel"><p class="admin__empty">No orders yet. Orders placed in the shop appear here.</p></div>
            @else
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
                                @foreach ($orders as $order)
                                    @php
                                        $orderId = (int) $order->id;
                                        $orderNo = order_number($orderId);
                                        $ordCur = (string) ($order->currency_code ?: 'USD');
                                        $ordRate = $order->exchange_rate > 0 ? (float) $order->exchange_rate : null;
                                        $payLabel = $optionLabel('payment', (string) $order->payment);
                                        $shipLabel = $optionLabel('shipping', (string) $order->delivery);
                                        $statusVal = $order->status->value;
                                        $trackPath = route('track.show', ['order' => $orderNo, 'email' => $order->customer_email], false);
                                        $trackLink = $baseUrl . $trackPath;
                                        $mailSubject = "Update on your Blush and Bloom order {$orderNo}";
                                        $mailBody = "Hi {$order->customer_name},\n\nYour order {$orderNo} is currently marked as " . ucfirst($statusVal) . '.'
                                            . (! empty($order->tracking_number) ? "\nCourier: " . ($order->tracking_carrier ?: 'Courier') . "\nTracking number: {$order->tracking_number}" : '')
                                            . "\n\nTrack your order anytime: {$trackLink}\n\nWarmly,\nBlush and Bloom";
                                        $mailtoHref = 'mailto:' . rawurlencode((string) $order->customer_email) . '?subject=' . rawurlencode($mailSubject) . '&body=' . rawurlencode($mailBody);
                                        $searchBlob = strtolower(implode(' ', [
                                            $orderNo, $order->customer_name, $order->customer_email, $order->phone,
                                            $order->city, $order->country, $order->tracking_number ?? '', $payLabel,
                                        ]));
                                        $itemCount = (int) $order->items->sum('quantity');
                                        $detailKey = 'order-' . $orderId;
                                        $linkedMessages = $order->getAttribute('linked_messages') ?? [];
                                        $customerOrderCount = (int) ($order->getAttribute('customer_order_count') ?? 1);
                                        $createdStr = $order->created_at?->format('Y-m-d H:i:s') ?? '';
                                    @endphp
                                    <tr
                                        class="data-table__row"
                                        data-order-row
                                        data-row-id="{{ $detailKey }}"
                                        data-status="{{ $statusVal }}"
                                        data-payment="{{ $order->payment }}"
                                        data-search="{{ $searchBlob }}"
                                    >
                                        <td>
                                            <strong class="cell-primary">{{ $orderNo }}</strong>
                                            <span class="cell-sub">{{ substr($createdStr, 0, 10) }} · {{ $itemCount }} item{{ $itemCount === 1 ? '' : 's' }}</span>
                                        </td>
                                        <td>
                                            <div class="cell-title-row">
                                                <strong class="cell-primary">{{ $order->customer_name }}</strong>
                                                @if ($customerOrderCount >= 2)
                                                    <span class="tag-pill">Repeat</span>
                                                @endif
                                                @if (! empty($linkedMessages))
                                                    <span class="tag-pill tag-pill--msg">{{ count($linkedMessages) }} msg</span>
                                                @endif
                                            </div>
                                            <span class="cell-sub">{{ $order->city }}{{ $order->country !== '' ? ', ' . $order->country : '' }}</span>
                                        </td>
                                        <td>
                                            <span class="cell-primary">{{ $payLabel }}</span>
                                            <span class="cell-sub">{{ $shipLabel }}</span>
                                        </td>
                                        <td>
                                            @if (! empty($order->tracking_number))
                                                <code class="tracking-code">{{ $order->tracking_number }}</code>
                                                <span class="cell-sub">{{ $order->tracking_carrier ?: 'Courier' }}</span>
                                            @else
                                                <span class="muted">—</span>
                                            @endif
                                        </td>
                                        <td class="is-num">
                                            <strong class="cell-primary">{{ money((int) $order->total_cents, $ordCur, $ordRate) }}</strong>
                                            <span class="cell-sub">{{ $ordCur }}</span>
                                        </td>
                                        <td>
                                            <span class="badge badge--{{ $statusVal }}">{{ ucfirst($statusVal) }}</span>
                                        </td>
                                        <td class="is-end">
                                            <div class="row-actions">
                                                <a class="btn btn-quiet btn-xs" href="{{ $trackPath }}" target="_blank" rel="noopener">Track</a>
                                                <button class="btn btn-ink btn-xs" type="button" aria-expanded="false" data-row-toggle="{{ $detailKey }}">Manage</button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr class="data-table__detail" data-detail-for="{{ $detailKey }}" hidden>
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
                                                                @foreach ($order->items as $item)
                                                                    <tr>
                                                                        <td>{{ $item->product?->name ?? 'Product' }}</td>
                                                                        <td class="is-num">{{ (int) $item->quantity }}</td>
                                                                        <td class="is-num">{{ money((int) $item->unit_price_cents * (int) $item->quantity, $ordCur, $ordRate) }}</td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                        <div class="detail-summary">
                                                            <span>Subtotal {{ money((int) $order->subtotal_cents, $ordCur, $ordRate) }}</span>
                                                            <span>Shipping {{ (int) $order->shipping_cents === 0 ? 'Free' : money((int) $order->shipping_cents, $ordCur, $ordRate) }} ({{ $shipLabel }})</span>
                                                            <span>Placed {{ $createdStr }} UTC</span>
                                                        </div>
                                                        @if ($order->notes !== '')
                                                            <p class="order__note-box"><strong>Customer note:</strong> {{ $order->notes }}</p>
                                                        @endif
                                                    </div>

                                                    <div class="detail-block">
                                                        <h3>Customer &amp; shipping</h3>
                                                        <div class="detail-copy">
                                                            <p>
                                                                <strong>{{ $order->customer_name }}</strong><br>
                                                                <a href="mailto:{{ $order->customer_email }}">{{ $order->customer_email }}</a><br>
                                                                @if ($order->phone !== '')
                                                                    <a href="tel:{{ preg_replace('#\s+#', '', (string) $order->phone) }}">{{ $order->phone }}</a>
                                                                @endif
                                                            </p>
                                                            @if ($order->address !== '')
                                                                <p>
                                                                    {{ $order->address }}<br>
                                                                    {{ $order->city }}{{ $order->postcode !== '' ? ', ' . $order->postcode : '' }}<br>
                                                                    {{ $order->country }}
                                                                </p>
                                                            @endif
                                                        </div>
                                                        <div class="detail-links">
                                                            <a class="btn btn-quiet btn-sm" href="{{ $trackPath }}" target="_blank" rel="noopener">Open tracking page</a>
                                                        </div>
                                                    </div>

                                                    <div class="detail-block">
                                                        <h3>Fulfillment &amp; tracking</h3>
                                                        <form method="post" action="{{ route('admin.orders.status') }}" class="fulfill-form">
                                                            @csrf
                                                            <input type="hidden" name="id" value="{{ $orderId }}">
                                                            <label>
                                                                <span>Status</span>
                                                                <select name="status">
                                                                    @foreach ($statuses as $status)
                                                                        <option value="{{ $status->value }}" @selected($status->value === $statusVal)>{{ ucfirst($status->value) }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </label>
                                                            <label>
                                                                <span>Courier</span>
                                                                <input type="text" name="tracking_carrier" maxlength="60" placeholder="e.g. J&amp;T Express, LBC, DHL" value="{{ ($order->tracking_carrier ?? '') !== '' ? $order->tracking_carrier : $defaultCarrier }}">
                                                            </label>
                                                            <label>
                                                                <span>Tracking number</span>
                                                                <input type="text" name="tracking_number" maxlength="80" placeholder="Enter tracking #" value="{{ $order->tracking_number ?? '' }}">
                                                            </label>
                                                            <label>
                                                                <span>Internal note</span>
                                                                <input type="text" name="admin_note" maxlength="300" placeholder="Private admin note" value="{{ $order->admin_note ?? '' }}">
                                                            </label>
                                                            <button class="btn btn-bloom btn-sm" type="submit">Save order</button>
                                                        </form>
                                                    </div>
                                                </div>

                                                @if (! empty($linkedMessages))
                                                    <div class="linked-box">
                                                        <h4>Linked support messages ({{ count($linkedMessages) }})</h4>
                                                        @foreach ($linkedMessages as $lm)
                                                            <div class="linked-msg">
                                                                <span class="badge badge--{{ $lm->status ?: 'open' }}">{{ ucfirst((string) ($lm->status ?: 'open')) }}</span>
                                                                <span>{{ mb_strimwidth((string) $lm->body, 0, 120, '…') }}</span>
                                                                <button type="button" class="link-plain" data-jump-tab="inbox">Open in inbox</button>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif

                                                <div class="order__actions">
                                                    <div class="order__actions-left">
                                                        <a class="btn btn-quiet btn-sm" href="{{ $mailtoHref }}" title="Opens your email app pre-filled with this order's status and tracking link">Draft status email</a>
                                                        <a class="btn btn-quiet btn-sm" href="{{ route('admin.orders.slip', ['order' => $orderId]) }}" target="_blank" rel="noopener">Print packing slip</a>
                                                    </div>
                                                    <form method="post" action="{{ route('admin.orders.delete') }}" data-confirm="Delete order {{ $orderNo }}? This cannot be undone.">
                                                        @csrf
                                                        <input type="hidden" name="id" value="{{ $orderId }}">
                                                        <button class="btn btn-danger btn-sm" type="submit">Delete order</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
            <p class="admin__empty" data-order-empty hidden>No orders match your current search or filters.</p>
        </div>

        <div class="admin-pane" data-pane="customers" hidden>
            <div class="toolbar panel">
                <div class="toolbar__search">
                    <label class="visually-hidden" for="customer-search">Search customers</label>
                    <input id="customer-search" type="search" placeholder="Search customer name, email, phone, location…" data-customer-search>
                </div>
                <div class="toolbar__chips" role="group" aria-label="Filter customers">
                    <button type="button" class="chip is-active" data-customer-filter="all">All ({{ count($customers) }})</button>
                    <button type="button" class="chip" data-customer-filter="repeat">Repeat buyers ({{ (int) $kpis['repeat_buyers'] }})</button>
                    <button type="button" class="chip" data-customer-filter="buyers">Buyers ({{ (int) $kpis['unique_buyers'] }})</button>
                    <button type="button" class="chip" data-customer-filter="leads">Contact leads</button>
                </div>
            </div>

            @if ($customers === [])
                <div class="panel"><p class="admin__empty">No customers yet. Profiles are automatically built from checkout orders and contact messages.</p></div>
            @else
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
                                @foreach ($customers as $cIdx => $cust)
                                    @php
                                        $seg = $cust['order_count'] >= 2 ? 'repeat' : ($cust['order_count'] === 1 ? 'buyer' : 'lead');
                                        $cSearch = strtolower(implode(' ', [$cust['name'], $cust['email'], $cust['phone'], $cust['location']]));
                                        $detailKey = 'cust-' . $cIdx;
                                        $locParts = array_map('trim', explode(',', $cust['location'], 2));
                                    @endphp
                                    <tr
                                        class="data-table__row"
                                        data-customer-row
                                        data-row-id="{{ $detailKey }}"
                                        data-segment="{{ $seg }}"
                                        data-search="{{ $cSearch }}"
                                    >
                                        <td>
                                            <div class="customer-cell">
                                                <span class="customer-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($cust['name'], 0, 1)) }}</span>
                                                <div>
                                                    <strong class="cell-primary">{{ $cust['name'] }}</strong>
                                                    <span class="cell-sub">Last active {{ substr($cust['last_activity'], 0, 10) }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <a class="cell-primary cell-link" href="mailto:{{ $cust['email'] }}">{{ $cust['email'] }}</a>
                                            @if ($cust['phone'] !== '')
                                                <span class="cell-sub">{{ $cust['phone'] }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($cust['location'] !== '')
                                                <span class="cell-primary cell-clip">{{ $locParts[0] }}</span>
                                                @if (isset($locParts[1]) && $locParts[1] !== '')
                                                    <span class="cell-sub cell-clip">{{ $locParts[1] }}</span>
                                                @endif
                                            @else
                                                <span class="muted">—</span>
                                            @endif
                                        </td>
                                        <td class="is-num"><strong>{{ (int) $cust['order_count'] }}</strong></td>
                                        <td class="is-num"><strong>{{ money((int) $cust['total_spend_cents']) }}</strong></td>
                                        <td class="is-num">{{ count($cust['messages']) }}</td>
                                        <td>
                                            <span class="badge badge--{{ $seg === 'repeat' ? 'paid' : ($seg === 'buyer' ? 'shipped' : 'pending') }}">
                                                {{ $seg === 'repeat' ? 'Returning' : ($seg === 'buyer' ? 'Customer' : 'Lead') }}
                                            </span>
                                        </td>
                                        <td class="is-end">
                                            <button class="btn btn-quiet btn-xs" type="button" aria-expanded="false" data-row-toggle="{{ $detailKey }}">View</button>
                                        </td>
                                    </tr>
                                    <tr class="data-table__detail" data-detail-for="{{ $detailKey }}" hidden>
                                        <td colspan="8">
                                            <div class="detail-drawer">
                                                <div class="detail-grid detail-grid--2">
                                                    <div class="detail-block">
                                                        <h3>Orders ({{ count($cust['orders']) }})</h3>
                                                        @if ($cust['orders'] === [])
                                                            <p class="muted">No orders placed yet.</p>
                                                        @else
                                                            <table class="sub-table">
                                                                <thead>
                                                                    <tr><th>Order</th><th>Status</th><th class="is-num">Total</th><th>Date</th><th class="is-end">Track</th></tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach ($cust['orders'] as $co)
                                                                        @php
                                                                            $coNo = order_number((int) $co->id);
                                                                            $coCur = (string) ($co->currency_code ?: 'USD');
                                                                            $coRate = $co->exchange_rate > 0 ? (float) $co->exchange_rate : null;
                                                                            $coTrack = route('track.show', ['order' => $coNo, 'email' => $co->customer_email]);
                                                                        @endphp
                                                                        <tr>
                                                                            <td><strong>{{ $coNo }}</strong></td>
                                                                            <td><span class="badge badge--{{ $co->status->value }}">{{ ucfirst($co->status->value) }}</span></td>
                                                                            <td class="is-num">{{ money((int) $co->total_cents, $coCur, $coRate) }}</td>
                                                                            <td class="muted">{{ $co->created_at?->format('Y-m-d') }}</td>
                                                                            <td class="is-end"><a class="link-plain" href="{{ $coTrack }}" target="_blank" rel="noopener">Open</a></td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        @endif
                                                    </div>
                                                    <div class="detail-block">
                                                        <h3>Contact messages ({{ count($cust['messages']) }})</h3>
                                                        @if ($cust['messages'] === [])
                                                            <p class="muted">No messages sent.</p>
                                                        @else
                                                            <table class="sub-table">
                                                                <thead>
                                                                    <tr><th>Status</th><th>Message</th><th>Date</th></tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach ($cust['messages'] as $cm)
                                                                        <tr>
                                                                            <td><span class="badge badge--{{ $cm->status ?: 'open' }}">{{ ucfirst((string) ($cm->status ?: 'open')) }}</span></td>
                                                                            <td>{{ mb_strimwidth((string) $cm->body, 0, 95, '…') }}</td>
                                                                            <td class="muted">{{ $cm->created_at?->format('Y-m-d') }}</td>
                                                                        </tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        @endif
                                                    </div>
                                                </div>
                                                <div class="order__actions">
                                                    <div class="order__actions-left">
                                                        <a class="btn btn-quiet btn-sm" href="mailto:{{ $cust['email'] }}">Email {{ $cust['name'] }}</a>
                                                        @if ($cust['phone'] !== '')
                                                            <a class="btn btn-quiet btn-sm" href="tel:{{ preg_replace('#\s+#', '', $cust['phone']) }}">Call {{ $cust['phone'] }}</a>
                                                        @endif
                                                    </div>
                                                    <span class="muted">Last activity {{ $cust['last_activity'] }} UTC</span>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
            <p class="admin__empty" data-customer-empty hidden>No customers match your filter.</p>
        </div>

        <div class="admin-pane" data-pane="inbox" hidden>
            <div class="toolbar panel">
                <div class="toolbar__search">
                    <label class="visually-hidden" for="inbox-search">Search messages</label>
                    <input id="inbox-search" type="search" placeholder="Search sender, email, order #, or message…" data-inbox-search>
                </div>
                <div class="toolbar__chips" role="group" aria-label="Filter messages by status">
                    <button type="button" class="chip is-active" data-inbox-status="all">All ({{ count($messages) }})</button>
                    <button type="button" class="chip" data-inbox-status="open">Open ({{ (int) $kpis['open_messages'] }})</button>
                    <button type="button" class="chip" data-inbox-status="replied">Replied ({{ (int) $kpis['replied_messages'] }})</button>
                    <button type="button" class="chip" data-inbox-status="resolved">Resolved ({{ (int) $kpis['resolved_messages'] }})</button>
                </div>
            </div>

            @if ($messages === [])
                <div class="panel"><p class="admin__empty">No messages yet. Inquiries submitted on the Contact page appear here automatically linked to customer orders.</p></div>
            @else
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
                                @foreach ($messages as $message)
                                    @php
                                        $msgId = (int) $message->id;
                                        $mStatus = (string) ($message->status ?: 'open');
                                        $topicKey = (string) ($message->topic ?: 'general');
                                        $topicLabel = $topics[$topicKey] ?? ucfirst($topicKey);
                                        $linkedOrder = $message->getAttribute('linked_order');
                                        $custOrders = $message->getAttribute('customer_orders') ?? [];
                                        $replySubject = 'Re: ' . ($message->order_ref ? '[' . $message->order_ref . '] ' : '') . $topicLabel . ' — Blush and Bloom';
                                        $replyDraft = (string) ($message->admin_reply ?? '');
                                        $mSearch = strtolower(implode(' ', [
                                            $message->name, $message->email, $message->order_ref ?? '', $topicLabel, $message->body,
                                        ]));
                                        $detailKey = 'msg-' . $msgId;
                                    @endphp
                                    <tr
                                        class="data-table__row"
                                        data-inbox-row
                                        data-row-id="{{ $detailKey }}"
                                        data-status="{{ $mStatus }}"
                                        data-search="{{ $mSearch }}"
                                    >
                                        <td>
                                            <strong class="cell-primary">{{ $message->name }}</strong>
                                            <span class="cell-sub">{{ $message->email }}</span>
                                        </td>
                                        <td>
                                            <div class="cell-title-row">
                                                <span class="tag-pill">{{ $topicLabel }}</span>
                                                @if (! empty($message->order_ref))
                                                    <span class="tag-pill tag-pill--order">{{ $message->order_ref }}</span>
                                                @endif
                                            </div>
                                            @if ($custOrders !== [])
                                                <span class="cell-sub">{{ count($custOrders) }} order{{ count($custOrders) === 1 ? '' : 's' }} on file</span>
                                            @endif
                                        </td>
                                        <td class="cell-msg">{{ mb_strimwidth((string) $message->body, 0, 90, '…') }}</td>
                                        <td class="muted">{{ $message->created_at?->format('Y-m-d H:i') }}</td>
                                        <td><span class="badge badge--{{ $mStatus }}">{{ ucfirst($mStatus) }}</span></td>
                                        <td class="is-end">
                                            <button class="btn btn-ink btn-xs" type="button" aria-expanded="false" data-row-toggle="{{ $detailKey }}">Reply</button>
                                        </td>
                                    </tr>
                                    <tr class="data-table__detail" data-detail-for="{{ $detailKey }}" hidden>
                                        <td colspan="6">
                                            <div class="detail-drawer">
                                                @if ($linkedOrder !== null || $custOrders !== [])
                                                    <div class="ticket__context">
                                                        @if ($linkedOrder !== null)
                                                            @php
                                                                $loNo = order_number((int) $linkedOrder->id);
                                                                $loCur = (string) ($linkedOrder->currency_code ?: 'USD');
                                                                $loRate = $linkedOrder->exchange_rate > 0 ? (float) $linkedOrder->exchange_rate : null;
                                                                $loTrack = route('track.show', ['order' => $loNo, 'email' => $linkedOrder->customer_email]);
                                                            @endphp
                                                            <span><strong>Matched order:</strong> {{ $loNo }} · {{ ucfirst($linkedOrder->status->value) }} · {{ money((int) $linkedOrder->total_cents, $loCur, $loRate) }}</span>
                                                            <a class="link-plain" href="{{ $loTrack }}" target="_blank" rel="noopener">Open tracking</a>
                                                        @endif
                                                        @if ($custOrders !== [])
                                                            <span class="muted">Customer history: {{ count($custOrders) }} order{{ count($custOrders) === 1 ? '' : 's' }} ({{ implode(', ', array_map(static fn ($o): string => order_number((int) $o->id), array_slice($custOrders, 0, 4))) }})</span>
                                                        @endif
                                                        <button type="button" class="link-plain" data-jump-order="{{ $message->email }}">Filter in Orders</button>
                                                    </div>
                                                @endif

                                                <p class="ticket__body">{!! nl2br(e($message->body)) !!}</p>

                                                <form method="post" action="{{ route('admin.messages.reply') }}" class="ticket__reply" data-ticket-form data-email="{{ $message->email }}" data-subject="{{ $replySubject }}">
                                                    @csrf
                                                    <input type="hidden" name="id" value="{{ $msgId }}">
                                                    <label class="visually-hidden" for="reply-{{ $msgId }}">Reply / note</label>
                                                    <textarea id="reply-{{ $msgId }}" name="admin_reply" rows="3" placeholder="Write a response or log your reply…" data-reply-text>{{ $replyDraft }}</textarea>
                                                    <div class="order__actions">
                                                        <div class="ticket__actions">
                                                            <select name="status" aria-label="Ticket status">
                                                                <option value="open" @selected($mStatus === 'open')>Open</option>
                                                                <option value="replied" @selected($mStatus === 'replied')>Replied</option>
                                                                <option value="resolved" @selected($mStatus === 'resolved')>Resolved</option>
                                                            </select>
                                                            <button class="btn btn-bloom btn-sm" type="submit">Save ticket</button>
                                                            <a class="btn btn-quiet btn-sm" href="mailto:{{ rawurlencode((string) $message->email) }}?subject={{ rawurlencode($replySubject) }}&amp;body={{ rawurlencode($replyDraft) }}" data-mailto-btn>Send via Email app</a>
                                                            @if ($message->replied_at !== null)
                                                                <span class="muted">Updated {{ $message->replied_at->format('Y-m-d H:i:s') }} UTC</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </form>

                                                <div class="order__actions">
                                                    <form method="post" action="{{ route('admin.messages.delete') }}" data-confirm="Delete this message?">
                                                        @csrf
                                                        <input type="hidden" name="id" value="{{ $msgId }}">
                                                        <button class="btn btn-danger btn-sm" type="submit">Delete message</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
            <p class="admin__empty" data-inbox-empty hidden>No messages match your filter.</p>
        </div>

        <div class="admin-pane" data-pane="products" hidden>
            <div class="panel">
                <div class="dash-card__head">
                    <h2 class="dash-card__title">Add new product</h2>
                    <span class="muted">Prices are stored in USD and converted automatically</span>
                </div>
                <form method="post" action="{{ route('admin.products.create') }}" enctype="multipart/form-data" class="fields">
                    @csrf
                    <div class="field">
                        <label for="prod-name">Product name</label>
                        <input id="prod-name" name="name" type="text" maxlength="120" required placeholder="e.g. Velvet Rose Cheek Tint">
                    </div>
                    <div class="field">
                        <label for="prod-category">Category</label>
                        <select id="prod-category" name="category" required>
                            @foreach ($groups as $groupSlug => $groupLabel)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach ($categories as $catSlug => $catMeta)
                                        @continue(($catMeta['group'] ?? '') !== $groupSlug)
                                        <option value="{{ $catSlug }}">{{ $catMeta['label'] }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="prod-price">Price (USD)</label>
                        <input id="prod-price" name="price" type="number" step="0.01" min="0.01" required placeholder="24.00">
                    </div>
                    <div class="field">
                        <label for="prod-image">Product image <span class="field__opt">optional · JPG, PNG, WebP</span></label>
                        <div class="upload-field" data-upload-field>
                            <input id="prod-image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="upload-field__input" data-upload-input>
                            <img class="upload-field__preview" src="" alt="Selected product preview" data-upload-preview hidden>
                            <div class="upload-field__copy">
                                <strong data-upload-name>Choose image file</strong>
                                <span class="muted">Up to 5MB</span>
                            </div>
                            <button class="btn btn-quiet btn-sm upload-field__clear" type="button" data-upload-clear hidden>Clear</button>
                        </div>
                    </div>
                    <div class="field field--full">
                        <label for="prod-desc">Description</label>
                        <textarea id="prod-desc" name="description" rows="2" maxlength="500" required placeholder="Short everyday description shown on the product card and detail page."></textarea>
                    </div>
                    <div class="field field--full">
                        <div class="order__actions-left">
                            <button class="btn btn-bloom btn-sm" type="submit">Add product</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="toolbar">
                <label class="toolbar__search">
                    <span class="visually-hidden">Search products</span>
                    <input type="search" placeholder="Search products by name, slug, or category…" data-product-search>
                </label>
                <div class="toolbar__chips" role="group" aria-label="Filter products by group">
                    <button class="chip is-active" type="button" data-product-group="all">All ({{ count($products) }})</button>
                    @foreach ($groups as $groupSlug => $groupLabel)
                        <button class="chip" type="button" data-product-group="{{ $groupSlug }}">{{ $groupLabel }}</button>
                    @endforeach
                </div>
            </div>

            @if ($products->isEmpty())
                <p class="admin__empty">No products in the catalog yet.</p>
            @else
                <div class="panel panel--table">
                    <div class="table-wrap">
                        <table class="data-table data-table--products">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th class="is-num">Price</th>
                                    <th class="is-num">Orders</th>
                                    <th class="is-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($products as $prod)
                                    @php
                                        $prodGroup = category_group($prod->category);
                                        $prodCatLabel = category_label($prod->category);
                                        $prodSearch = strtolower($prod->name . ' ' . $prod->slug . ' ' . $prodCatLabel . ' ' . $prodGroup);
                                        $linkedOrders = (int) ($prod->order_items_count ?? 0);
                                    @endphp
                                    <tr class="data-table__row" data-product-row data-group="{{ $prodGroup }}" data-search="{{ $prodSearch }}">
                                        <td>
                                            <div class="admin-prod">
                                                @if ($prod->image_url !== '')
                                                    <img class="admin-prod__thumb" src="{{ $prod->image_url }}" alt="" loading="lazy" onerror="this.remove()">
                                                @else
                                                    <span class="admin-prod__thumb admin-prod__thumb--empty" aria-hidden="true"></span>
                                                @endif
                                                <div class="admin-prod__meta">
                                                    <a class="cell-primary admin-prod__name" href="{{ route('shop.show', ['slug' => $prod->slug]) }}" target="_blank" rel="noopener">{{ $prod->name }}</a>
                                                    <span class="cell-sub admin-prod__desc">{{ $prod->description }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="cell-primary">{{ $prodCatLabel }}</span>
                                            <span class="cell-sub">{{ $groups[$prodGroup] ?? ucfirst($prodGroup) }}</span>
                                        </td>
                                        <td class="is-num">
                                            <strong class="cell-primary">{{ money((int) $prod->price_cents) }}</strong>
                                            <span class="cell-sub">${{ number_format(((int) $prod->price_cents) / 100, 2) }} USD</span>
                                        </td>
                                        <td class="is-num">
                                            <span class="cell-primary">{{ $linkedOrders }}</span>
                                        </td>
                                        <td class="is-end">
                                            @if ($linkedOrders > 0)
                                                <button class="btn btn-quiet btn-sm" type="button" disabled title="Linked to {{ $linkedOrders }} order item(s)">In orders</button>
                                            @else
                                                <form method="post" action="{{ route('admin.products.delete') }}" data-confirm="Remove {{ $prod->name }} from the shop?">
                                                    @csrf
                                                    <input type="hidden" name="id" value="{{ (int) $prod->id }}">
                                                    <button class="btn btn-danger btn-sm" type="submit">Remove</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
            <p class="admin__empty" data-product-empty hidden>No products match your search.</p>
        </div>

        <div class="admin-pane" data-pane="integrations" hidden>
            <div class="dash-grid">
                <div class="panel">
                    <div class="dash-card__head">
                        <h2 class="dash-card__title">Webhook notifications</h2>
                        <span class="badge {{ $webhookUrl !== '' ? 'badge--paid' : 'badge--pending' }}">{{ $webhookUrl !== '' ? 'Connected' : 'Not set' }}</span>
                    </div>
                    <p class="muted" style="margin-bottom:1.1rem">Get instant alerts in Discord, Slack, or any custom JSON endpoint whenever an order is placed or a customer sends a message.</p>
                    <form method="post" action="{{ route('admin.integrations.save') }}" class="fields fields--one">
                        @csrf
                        <div class="field">
                            <label for="int-webhook">Webhook URL</label>
                            <input id="int-webhook" name="webhook_url" type="url" placeholder="https://discord.com/api/webhooks/… or https://hooks.slack.com/…" value="{{ $webhookUrl }}">
                        </div>
                        <div class="check-row">
                            <label><input type="checkbox" name="webhook_on_order" value="1" @checked($webhookOnOrder)> Notify on new order</label>
                            <label><input type="checkbox" name="webhook_on_message" value="1" @checked($webhookOnMsg)> Notify on new contact message</label>
                        </div>
                        <div class="field">
                            <label for="int-carrier">Default shipping courier</label>
                            <input id="int-carrier" name="default_carrier" type="text" maxlength="60" placeholder="e.g. J&amp;T Express, LBC, GrabExpress" value="{{ $defaultCarrier }}">
                        </div>
                        <div class="field">
                            <label for="int-notice">Order tracker notice <span class="field__opt">optional</span></label>
                            <input id="int-notice" name="store_notice" type="text" maxlength="240" placeholder="Shown on /track (e.g. Same-day dispatch before 2pm PHT)" value="{{ $storeNotice }}">
                        </div>
                        <div class="order__actions-left">
                            <button class="btn btn-bloom btn-sm" type="submit">Save settings</button>
                            <button class="btn btn-quiet btn-sm" type="submit" formaction="{{ route('admin.integrations.test') }}">Send test webhook</button>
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
                            <a class="btn btn-ink btn-sm" href="{{ route('track.show') }}" target="_blank" rel="noopener">Open /track portal</a>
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
                            <a class="btn btn-quiet btn-sm" href="{{ route('admin.export.orders') }}">Orders CSV ({{ count($orders) }})</a>
                            <a class="btn btn-quiet btn-sm" href="{{ route('admin.export.customers') }}">Customers CSV ({{ count($customers) }})</a>
                        </div>
                    </div>

                    <hr class="int-divider">

                    <div>
                        <div class="dash-card__head">
                            <h2 class="dash-card__title">Active store services</h2>
                        </div>
                        <dl class="diag-list">
                            <div><dt>Support email</dt><dd>{{ (string) config('shop.email') }}</dd></div>
                            <div><dt>Payment options</dt><dd>{{ implode(', ', array_column((array) config('shop.payment'), 'label')) }}</dd></div>
                            <div><dt>IP geolocation</dt><dd>{{ $currency['country_name'] ?: 'Fallback' }} → {{ $currency['code'] }} ({{ $currency['symbol'] }})</dd></div>
                            <div><dt>Location dataset</dt><dd>250 countries · 134,472 cities · SVG flags</dd></div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>
@endsection
