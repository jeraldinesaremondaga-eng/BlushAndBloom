<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Message;
use App\Models\Order;
use Illuminate\Support\Collection;

class AdminAnalyticsService
{
    public function __construct(private CurrencyService $currency)
    {
    }

    public function build(Collection $orders, Collection $messages): array
    {
        $revenueStatuses = ['paid', 'shipped', 'delivered'];
        $statusCounts = ['pending' => 0, 'paid' => 0, 'shipped' => 0, 'delivered' => 0, 'cancelled' => 0];
        $totalRevenueCents = 0;
        $revenueOrderCount = 0;

        $paymentTotals = [];
        $countryTotals = [];
        $productTotals = [];
        $ordersById = [];
        $ordersByEmail = [];
        $messagesByEmail = [];
        $messagesByOrderId = [];

        $msgCounts = ['open' => 0, 'replied' => 0, 'resolved' => 0];
        foreach ($messages as $m) {
            $st = (string) ($m->status ?: 'open');
            $msgCounts[$st] = ($msgCounts[$st] ?? 0) + 1;
            $emailKey = mb_strtolower(trim((string) $m->email), 'UTF-8');
            if ($emailKey !== '') {
                $messagesByEmail[$emailKey][] = $m;
            }
            $ref = strtoupper(trim((string) ($m->order_ref ?? '')));
            if ($ref !== '' && preg_match('/^(?:BB-?)?0*(\d+)$/i', $ref, $match) === 1) {
                $messagesByOrderId[(int) $match[1]][] = $m;
            }
        }

        foreach ($orders as $order) {
            $id = (int) $order->id;
            $ordersById[$id] = $order;
            $status = $order->status->value;
            $statusCounts[$status] = ($statusCounts[$status] ?? 0) + 1;

            $totalCents = (int) $order->total_cents;
            if (in_array($status, $revenueStatuses, true)) {
                $totalRevenueCents += $totalCents;
                $revenueOrderCount++;
            }

            if ($status !== 'cancelled') {
                $payKey = (string) $order->payment;
                if (! isset($paymentTotals[$payKey])) {
                    $paymentTotals[$payKey] = [
                        'key' => $payKey,
                        'label' => (string) config("shop.payment.{$payKey}.label", ucfirst($payKey)),
                        'count' => 0,
                        'revenue_cents' => 0,
                    ];
                }
                $paymentTotals[$payKey]['count']++;
                $paymentTotals[$payKey]['revenue_cents'] += $totalCents;

                $country = trim((string) ($order->country ?? '')) ?: 'Unknown';
                if (! isset($countryTotals[$country])) {
                    $countryTotals[$country] = ['country' => $country, 'count' => 0, 'revenue_cents' => 0];
                }
                $countryTotals[$country]['count']++;
                $countryTotals[$country]['revenue_cents'] += $totalCents;

                foreach ($order->items as $item) {
                    $pid = (int) $item->product_id;
                    if (! isset($productTotals[$pid])) {
                        $productTotals[$pid] = [
                            'name' => (string) ($item->product?->name ?? 'Product'),
                            'category' => (string) ($item->product?->category ?? 'face'),
                            'units' => 0,
                            'revenue_cents' => 0,
                        ];
                    }
                    $qty = (int) $item->quantity;
                    $productTotals[$pid]['units'] += $qty;
                    $productTotals[$pid]['revenue_cents'] += $qty * (int) $item->unit_price_cents;
                }
            }

            $emailKey = mb_strtolower(trim((string) $order->customer_email), 'UTF-8');
            if ($emailKey !== '') {
                $ordersByEmail[$emailKey][] = $order;
            }
        }

        $customers = [];
        foreach ($orders as $order) {
            $emailKey = mb_strtolower(trim((string) $order->customer_email), 'UTF-8');
            if ($emailKey === '') {
                continue;
            }
            if (! isset($customers[$emailKey])) {
                $customers[$emailKey] = [
                    'name' => (string) $order->customer_name,
                    'email' => (string) $order->customer_email,
                    'phone' => (string) ($order->phone ?? ''),
                    'location' => trim(implode(', ', array_filter([
                        trim((string) ($order->city ?? '')),
                        trim((string) ($order->country ?? '')),
                    ]))),
                    'order_count' => 0,
                    'total_spend_cents' => 0,
                    'last_activity' => $order->created_at?->format('Y-m-d H:i:s') ?? '',
                    'orders' => [],
                    'messages' => $messagesByEmail[$emailKey] ?? [],
                ];
            }
            $customers[$emailKey]['order_count']++;
            if ($order->status->value !== 'cancelled') {
                $customers[$emailKey]['total_spend_cents'] += (int) $order->total_cents;
            }
            if ($customers[$emailKey]['phone'] === '' && ! empty($order->phone)) {
                $customers[$emailKey]['phone'] = (string) $order->phone;
            }
            $customers[$emailKey]['orders'][] = $order;
        }

        foreach ($messages as $m) {
            $emailKey = mb_strtolower(trim((string) $m->email), 'UTF-8');
            if ($emailKey === '' || isset($customers[$emailKey])) {
                continue;
            }
            $customers[$emailKey] = [
                'name' => (string) $m->name,
                'email' => (string) $m->email,
                'phone' => '',
                'location' => '',
                'order_count' => 0,
                'total_spend_cents' => 0,
                'last_activity' => $m->created_at?->format('Y-m-d H:i:s') ?? '',
                'orders' => [],
                'messages' => $messagesByEmail[$emailKey] ?? [$m],
            ];
        }

        uasort($customers, static fn (array $a, array $b): int => [$b['total_spend_cents'], $b['order_count'], $b['last_activity']]
            <=> [$a['total_spend_cents'], $a['order_count'], $a['last_activity']]);

        $orderingCustomers = array_filter($customers, static fn (array $c): bool => $c['order_count'] > 0);
        $repeatCustomers = array_filter($orderingCustomers, static fn (array $c): bool => $c['order_count'] >= 2);
        $uniqueBuyers = count($orderingCustomers);
        $repeatCount = count($repeatCustomers);

        usort($paymentTotals, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);
        $nonCancelledOrders = max(1, $orders->count() - $statusCounts['cancelled']);
        foreach ($paymentTotals as &$p) {
            $p['pct'] = (int) round(($p['count'] / $nonCancelledOrders) * 100);
        }
        unset($p);

        usort($countryTotals, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);
        foreach ($countryTotals as &$c) {
            $c['pct'] = (int) round(($c['count'] / $nonCancelledOrders) * 100);
        }
        unset($c);

        usort($productTotals, static fn (array $a, array $b): int => $b['revenue_cents'] <=> $a['revenue_cents']);
        $topProducts = array_slice($productTotals, 0, 6);
        $maxProdRev = max(1, (int) ($topProducts[0]['revenue_cents'] ?? 1));
        foreach ($topProducts as &$pr) {
            $pr['pct'] = (int) round(($pr['revenue_cents'] / $maxProdRev) * 100);
        }
        unset($pr);

        $enrichedOrders = [];
        foreach ($orders as $order) {
            $id = (int) $order->id;
            $emailKey = mb_strtolower(trim((string) $order->customer_email), 'UTF-8');
            $linked = [];
            $seenIds = [];
            foreach (array_merge($messagesByOrderId[$id] ?? [], $messagesByEmail[$emailKey] ?? []) as $msg) {
                $mid = (int) $msg->id;
                if (! isset($seenIds[$mid])) {
                    $seenIds[$mid] = true;
                    $linked[] = $msg;
                }
            }
            $order->setAttribute('linked_messages', $linked);
            $order->setAttribute('customer_order_count', count($ordersByEmail[$emailKey] ?? []));
            $enrichedOrders[] = $order;
        }

        $enrichedMessages = [];
        foreach ($messages as $m) {
            $emailKey = mb_strtolower(trim((string) $m->email), 'UTF-8');
            $linkedOrder = null;
            $ref = strtoupper(trim((string) ($m->order_ref ?? '')));
            if ($ref !== '' && preg_match('/^(?:BB-?)?0*(\d+)$/i', $ref, $match) === 1) {
                $linkedOrder = $ordersById[(int) $match[1]] ?? null;
            }
            $m->setAttribute('linked_order', $linkedOrder);
            $m->setAttribute('customer_orders', $ordersByEmail[$emailKey] ?? []);
            $enrichedMessages[] = $m;
        }

        $activity = [];
        foreach ($orders as $o) {
            $activity[] = [
                'type' => 'order',
                'id' => (int) $o->id,
                'title' => order_number((int) $o->id) . ' — ' . (string) $o->customer_name,
                'meta' => ucfirst($o->status->value) . ' · ' . (string) config("shop.payment.{$o->payment}.label", $o->payment),
                'amount' => $this->currency->format(
                    (int) $o->total_cents,
                    (string) ($o->currency_code ?: 'USD'),
                    $o->exchange_rate > 0 ? (float) $o->exchange_rate : null,
                ),
                'time' => $o->created_at?->format('Y-m-d H:i:s') ?? '',
                'target_tab' => 'orders',
            ];
        }
        foreach ($messages as $m) {
            $refLabel = ! empty($m->order_ref) ? ' (' . $m->order_ref . ')' : '';
            $activity[] = [
                'type' => 'message',
                'id' => (int) $m->id,
                'title' => 'Message from ' . (string) $m->name . $refLabel,
                'meta' => ucfirst((string) ($m->status ?: 'open')) . ' · ' . mb_strimwidth((string) $m->body, 0, 72, '…'),
                'amount' => '',
                'time' => $m->created_at?->format('Y-m-d H:i:s') ?? '',
                'target_tab' => 'inbox',
            ];
        }
        usort($activity, static fn (array $a, array $b): int => strcmp($b['time'], $a['time']));
        $activity = array_slice($activity, 0, 8);

        return [
            'kpis' => [
                'revenue_cents' => $totalRevenueCents,
                'avg_order_cents' => $revenueOrderCount > 0 ? (int) round($totalRevenueCents / $revenueOrderCount) : 0,
                'total_orders' => $orders->count(),
                'status_counts' => $statusCounts,
                'unique_customers' => count($customers),
                'unique_buyers' => $uniqueBuyers,
                'repeat_buyers' => $repeatCount,
                'repeat_rate' => $uniqueBuyers > 0 ? (int) round(($repeatCount / $uniqueBuyers) * 100) : 0,
                'open_messages' => $msgCounts['open'] ?? 0,
                'replied_messages' => $msgCounts['replied'] ?? 0,
                'resolved_messages' => $msgCounts['resolved'] ?? 0,
                'total_messages' => $messages->count(),
            ],
            'payments' => $paymentTotals,
            'countries' => array_slice($countryTotals, 0, 6),
            'top_products' => $topProducts,
            'customers' => array_values($customers),
            'orders' => $enrichedOrders,
            'messages' => $enrichedMessages,
            'activity' => $activity,
        ];
    }
}
