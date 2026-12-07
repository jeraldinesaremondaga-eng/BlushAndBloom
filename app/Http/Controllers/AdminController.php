<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Message;
use App\Models\Order;
use App\Models\Setting;
use App\Services\AdminAnalyticsService;
use App\Services\CurrencyService;
use App\Services\WebhookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function __construct(
        private AdminAnalyticsService $analytics,
        private CurrencyService $currency,
        private WebhookService $webhook,
    ) {
    }

    public function index(Request $request): View
    {
        $orders = Order::with('items.product')->orderByDesc('id')->get();
        $messages = Message::query()->orderByDesc('id')->get();
        $data = $this->analytics->build($orders, $messages);

        return view('admin', [
            'title' => 'Admin Dashboard | Blush and Bloom',
            'analytics' => $data,
            'orders' => $data['orders'],
            'messages' => $data['messages'],
            'customers' => $data['customers'],
            'statuses' => OrderStatus::cases(),
            'settings' => Setting::allAsMap(),
            'topics' => (array) config('shop.topics', []),
            'currency' => $this->currency->current(),
            'baseUrl' => $request->getSchemeAndHttpHost(),
        ]);
    }

    public function updateOrder(Request $request): RedirectResponse
    {
        $status = OrderStatus::tryFrom((string) $request->input('status', ''));
        if ($status === null) {
            return $this->finish('danger', 'Choose a valid order status.', '#orders');
        }

        $id = (int) $request->input('id', 0);
        $order = Order::query()->find($id);
        if ($order === null) {
            return $this->finish('danger', 'Order not found.', '#orders');
        }

        $order->update([
            'status' => $status,
            'tracking_carrier' => mb_substr(trim((string) $request->input('tracking_carrier', '')), 0, 60),
            'tracking_number' => mb_substr(trim((string) $request->input('tracking_number', '')), 0, 80),
            'admin_note' => mb_substr(trim((string) $request->input('admin_note', '')), 0, 300),
        ]);

        return $this->finish('success', 'Order ' . order_number($id) . ' updated.', '#orders');
    }

    public function deleteOrder(Request $request): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        Order::query()->where('id', $id)->delete();

        return $this->finish('success', 'Order deleted.', '#orders');
    }

    public function packingSlip(Order $order): View
    {
        $order->load('items.product');

        return view('packing-slip', [
            'order' => $order,
        ]);
    }

    public function replyMessage(Request $request): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        $message = Message::query()->find($id);
        if ($message === null) {
            return $this->finish('danger', 'Message not found.', '#inbox');
        }

        $status = (string) $request->input('status', 'replied');
        if (! in_array($status, ['open', 'replied', 'resolved'], true)) {
            $status = 'open';
        }

        $reply = mb_substr(trim((string) $request->input('admin_reply', '')), 0, 2000);
        $update = [
            'status' => $status,
            'admin_reply' => $reply,
        ];
        if ($reply !== '') {
            $update['replied_at'] = now();
        }

        $message->update($update);

        return $this->finish('success', 'Support ticket updated.', '#inbox');
    }

    public function deleteMessage(Request $request): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        Message::query()->where('id', $id)->delete();

        return $this->finish('success', 'Message deleted.', '#inbox');
    }

    public function saveIntegrations(Request $request): RedirectResponse
    {
        $webhookUrl = trim((string) $request->input('webhook_url', ''));
        if ($webhookUrl !== '' && ! filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
            return $this->finish('danger', 'Enter a valid webhook URL starting with http:// or https://.', '#integrations');
        }

        Setting::setValue('webhook_url', $webhookUrl);
        Setting::setValue('webhook_on_order', $request->has('webhook_on_order') ? '1' : '0');
        Setting::setValue('webhook_on_message', $request->has('webhook_on_message') ? '1' : '0');
        Setting::setValue('default_carrier', mb_substr(trim((string) $request->input('default_carrier', '')), 0, 60));
        Setting::setValue('store_notice', mb_substr(trim((string) $request->input('store_notice', '')), 0, 240));

        return $this->finish('success', 'Integration settings saved.', '#integrations');
    }

    public function testWebhook(Request $request): RedirectResponse
    {
        $url = trim((string) $request->input('webhook_url', Setting::getValue('webhook_url')));
        if ($url === '') {
            return $this->finish('danger', 'Save or enter a webhook URL first before testing.', '#integrations');
        }

        $result = $this->webhook->test($url);

        return $this->finish($result['ok'] ? 'success' : 'danger', $result['message'], '#integrations');
    }

    public function exportOrdersCsv(): StreamedResponse
    {
        $orders = Order::with('items.product')->orderByDesc('id')->get();
        $filename = 'blush-and-bloom-orders-' . gmdate('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($orders): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Order No', 'Placed (UTC)', 'Customer', 'Email', 'Phone',
                'Address', 'City', 'Postcode', 'Country', 'Items',
                'Payment', 'Delivery', 'Currency', 'Subtotal', 'Shipping', 'Total',
                'Status', 'Courier', 'Tracking Number', 'Customer Notes', 'Admin Note',
            ], ',', '"', '');

            foreach ($orders as $order) {
                $cur = (string) ($order->currency_code ?: 'USD');
                $rate = $order->exchange_rate > 0 ? (float) $order->exchange_rate : null;
                $itemsSummary = $order->items
                    ->map(static fn ($it): string => $it->quantity . 'x ' . ($it->product?->name ?? 'Product'))
                    ->implode('; ');

                fputcsv($out, [
                    order_number((int) $order->id),
                    $order->created_at?->format('Y-m-d H:i:s') ?? '',
                    $order->customer_name,
                    $order->customer_email,
                    $order->phone,
                    $order->address,
                    $order->city,
                    $order->postcode,
                    $order->country,
                    $itemsSummary,
                    (string) config("shop.payment.{$order->payment}.label", $order->payment),
                    (string) config("shop.shipping.{$order->delivery}.label", $order->delivery),
                    $cur,
                    $this->currency->format((int) $order->subtotal_cents, $cur, $rate),
                    $this->currency->format((int) $order->shipping_cents, $cur, $rate),
                    $this->currency->format((int) $order->total_cents, $cur, $rate),
                    ucfirst($order->status->value),
                    $order->tracking_carrier ?? '',
                    $order->tracking_number ?? '',
                    $order->notes ?? '',
                    $order->admin_note ?? '',
                ], ',', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function exportCustomersCsv(): StreamedResponse
    {
        $orders = Order::with('items.product')->orderByDesc('id')->get();
        $messages = Message::query()->orderByDesc('id')->get();
        $analytics = $this->analytics->build($orders, $messages);
        $filename = 'blush-and-bloom-customers-' . gmdate('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($analytics): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Name', 'Email', 'Phone', 'Location', 'Orders', 'Total Spend', 'Messages', 'Last Activity (UTC)'], ',', '"', '');

            foreach ($analytics['customers'] as $c) {
                fputcsv($out, [
                    $c['name'],
                    $c['email'],
                    $c['phone'],
                    $c['location'],
                    $c['order_count'],
                    $this->currency->format((int) $c['total_spend_cents']),
                    count($c['messages']),
                    $c['last_activity'],
                ], ',', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    private function finish(string $type, string $message, string $hash = ''): RedirectResponse
    {
        return redirect()->to(route('admin.index') . $hash)
            ->with('flash', ['type' => $type, 'message' => $message]);
    }
}
