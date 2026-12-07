<?php

declare(strict_types=1);

namespace App;

/**
 * Computes store KPIs, product/payment/country breakdowns, and unified accountless customer profiles
 * linking orders and contact messages by email and order reference.
 */
final class AdminAnalytics
{
    /**
     * @param list<array> $orders
     * @param list<array> $messages
     * @return array<string, mixed>
     */
    public static function build(array $orders, array $messages): array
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

        // Index messages by email and order ref first
        $msgCounts = ['open' => 0, 'replied' => 0, 'resolved' => 0];
        foreach ($messages as $m) {
            $st = (string) ($m['status'] ?? 'open');
            $msgCounts[$st] = ($msgCounts[$st] ?? 0) + 1;
            $emailKey = mb_strtolower(trim((string) $m['email']), 'UTF-8');
            if ($emailKey !== '') {
                $messagesByEmail[$emailKey][] = $m;
            }
            $ref = strtoupper(trim((string) ($m['order_ref'] ?? '')));
            if ($ref !== '' && preg_match('/^(?:BB-?)?0*(\d+)$/i', $ref, $match) === 1) {
                $messagesByOrderId[(int) $match[1]][] = $m;
            }
        }

        // Aggregate orders
        foreach ($orders as $order) {
            $id = (int) $order['id'];
            $ordersById[$id] = $order;
            $status = (string) $order['status'];
            $statusCounts[$status] = ($statusCounts[$status] ?? 0) + 1;

            $totalCents = (int) $order['total_cents'];
            $isRevenue = in_array($status, $revenueStatuses, true);
            if ($isRevenue) {
                $totalRevenueCents += $totalCents;
                $revenueOrderCount++;
            }

            if ($status !== 'cancelled') {
                $payKey = (string) $order['payment'];
                if (!isset($paymentTotals[$payKey])) {
                    $paymentTotals[$payKey] = [
                        'key' => $payKey,
                        'label' => (string) config("payment.{$payKey}.label", ucfirst($payKey)),
                        'count' => 0,
                        'revenue_cents' => 0,
                    ];
                }
                $paymentTotals[$payKey]['count']++;
                $paymentTotals[$payKey]['revenue_cents'] += $totalCents;

                $country = trim((string) ($order['country'] ?? '')) ?: 'Unknown';
                if (!isset($countryTotals[$country])) {
                    $countryTotals[$country] = ['country' => $country, 'count' => 0, 'revenue_cents' => 0];
                }
                $countryTotals[$country]['count']++;
                $countryTotals[$country]['revenue_cents'] += $totalCents;

                foreach ($order['items'] as $item) {
                    $pid = (int) $item['product_id'];
                    if (!isset($productTotals[$pid])) {
                        $productTotals[$pid] = [
                            'name' => (string) $item['product_name'],
                            'category' => (string) $item['category'],
                            'units' => 0,
                            'revenue_cents' => 0,
                        ];
                    }
                    $qty = (int) $item['quantity'];
                    $productTotals[$pid]['units'] += $qty;
                    $productTotals[$pid]['revenue_cents'] += $qty * (int) $item['unit_price_cents'];
                }
            }

            $emailKey = mb_strtolower(trim((string) $order['customer_email']), 'UTF-8');
            if ($emailKey !== '') {
                $ordersByEmail[$emailKey][] = $order;
            }
        }

        // Build unified accountless Customer Profiles (orders + contact messages)
        $customers = [];
        foreach ($orders as $order) {
            $emailKey = mb_strtolower(trim((string) $order['customer_email']), 'UTF-8');
            if ($emailKey === '') {
                continue;
            }
            if (!isset($customers[$emailKey])) {
                $customers[$emailKey] = [
                    'name' => (string) $order['customer_name'],
                    'email' => (string) $order['customer_email'],
                    'phone' => (string) ($order['phone'] ?? ''),
                    'location' => trim(implode(', ', array_filter([
                        trim((string) ($order['city'] ?? '')),
                        trim((string) ($order['country'] ?? '')),
                    ]))),
                    'order_count' => 0,
                    'total_spend_cents' => 0,
                    'last_activity' => (string) $order['created_at'],
                    'orders' => [],
                    'messages' => $messagesByEmail[$emailKey] ?? [],
                ];
            }
            $customers[$emailKey]['order_count']++;
            if ((string) $order['status'] !== 'cancelled') {
                $customers[$emailKey]['total_spend_cents'] += (int) $order['total_cents'];
            }
            if ($customers[$emailKey]['phone'] === '' && !empty($order['phone'])) {
                $customers[$emailKey]['phone'] = (string) $order['phone'];
            }
            $customers[$emailKey]['orders'][] = $order;
        }

        // Include contact-only leads (sent a message without ordering yet)
        foreach ($messages as $m) {
            $emailKey = mb_strtolower(trim((string) $m['email']), 'UTF-8');
            if ($emailKey === '' || isset($customers[$emailKey])) {
                continue;
            }
            $customers[$emailKey] = [
                'name' => (string) $m['name'],
                'email' => (string) $m['email'],
                'phone' => '',
                'location' => '',
                'order_count' => 0,
                'total_spend_cents' => 0,
                'last_activity' => (string) $m['created_at'],
                'orders' => [],
                'messages' => $messagesByEmail[$emailKey] ?? [$m],
            ];
        }

        uasort($customers, static function (array $a, array $b): int {
            return [$b['total_spend_cents'], $b['order_count'], $b['last_activity']]
                <=> [$a['total_spend_cents'], $a['order_count'], $a['last_activity']];
        });

        $orderingCustomers = array_filter($customers, static fn (array $c): bool => $c['order_count'] > 0);
        $repeatCustomers = array_filter($orderingCustomers, static fn (array $c): bool => $c['order_count'] >= 2);
        $uniqueBuyers = count($orderingCustomers);
        $repeatCount = count($repeatCustomers);

        // Sort breakdowns
        usort($paymentTotals, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);
        $nonCancelledOrders = max(1, count($orders) - $statusCounts['cancelled']);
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

        // Enrich orders with linked contact messages + customer order count
        $enrichedOrders = [];
        foreach ($orders as $order) {
            $id = (int) $order['id'];
            $emailKey = mb_strtolower(trim((string) $order['customer_email']), 'UTF-8');
            $linked = [];
            $seenIds = [];
            foreach (array_merge($messagesByOrderId[$id] ?? [], $messagesByEmail[$emailKey] ?? []) as $msg) {
                $mid = (int) $msg['id'];
                if (!isset($seenIds[$mid])) {
                    $seenIds[$mid] = true;
                    $linked[] = $msg;
                }
            }
            $order['linked_messages'] = $linked;
            $order['customer_order_count'] = count($ordersByEmail[$emailKey] ?? []);
            $enrichedOrders[] = $order;
        }

        // Enrich messages with linked order & customer order history
        $enrichedMessages = [];
        foreach ($messages as $m) {
            $emailKey = mb_strtolower(trim((string) $m['email']), 'UTF-8');
            $linkedOrder = null;
            $ref = strtoupper(trim((string) ($m['order_ref'] ?? '')));
            if ($ref !== '' && preg_match('/^(?:BB-?)?0*(\d+)$/i', $ref, $match) === 1) {
                $linkedOrder = $ordersById[(int) $match[1]] ?? null;
            }
            $m['linked_order'] = $linkedOrder;
            $m['customer_orders'] = $ordersByEmail[$emailKey] ?? [];
            $enrichedMessages[] = $m;
        }

        // Merged activity timeline (latest 8 orders + messages)
        $activity = [];
        foreach ($orders as $o) {
            $activity[] = [
                'type' => 'order',
                'id' => (int) $o['id'],
                'title' => order_number((int) $o['id']) . ' — ' . (string) $o['customer_name'],
                'meta' => ucfirst((string) $o['status']) . ' · ' . (string) config("payment.{$o['payment']}.label", $o['payment']),
                'amount' => money((int) $o['total_cents'], (string) ($o['currency_code'] ?? 'USD'), isset($o['exchange_rate']) ? (float) $o['exchange_rate'] : null),
                'time' => (string) $o['created_at'],
                'target_tab' => 'orders',
            ];
        }
        foreach ($messages as $m) {
            $refLabel = !empty($m['order_ref']) ? ' (' . $m['order_ref'] . ')' : '';
            $activity[] = [
                'type' => 'message',
                'id' => (int) $m['id'],
                'title' => 'Message from ' . (string) $m['name'] . $refLabel,
                'meta' => ucfirst((string) ($m['status'] ?? 'open')) . ' · ' . mb_strimwidth((string) $m['body'], 0, 72, '…'),
                'amount' => '',
                'time' => (string) $m['created_at'],
                'target_tab' => 'inbox',
            ];
        }
        usort($activity, static fn (array $a, array $b): int => strcmp($b['time'], $a['time']));
        $activity = array_slice($activity, 0, 8);

        return [
            'kpis' => [
                'revenue_cents' => $totalRevenueCents,
                'avg_order_cents' => $revenueOrderCount > 0 ? (int) round($totalRevenueCents / $revenueOrderCount) : 0,
                'total_orders' => count($orders),
                'status_counts' => $statusCounts,
                'unique_customers' => count($customers),
                'unique_buyers' => $uniqueBuyers,
                'repeat_buyers' => $repeatCount,
                'repeat_rate' => $uniqueBuyers > 0 ? (int) round(($repeatCount / $uniqueBuyers) * 100) : 0,
                'open_messages' => $msgCounts['open'] ?? 0,
                'replied_messages' => $msgCounts['replied'] ?? 0,
                'resolved_messages' => $msgCounts['resolved'] ?? 0,
                'total_messages' => count($messages),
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
