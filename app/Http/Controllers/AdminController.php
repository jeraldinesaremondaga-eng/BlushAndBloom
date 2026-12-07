<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\AdminAnalyticsService;
use App\Services\CurrencyService;
use App\Services\WebhookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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
        $products = Product::query()->withCount('orderItems')->orderByDesc('id')->get();
        $data = $this->analytics->build($orders, $messages);

        return view('admin', [
            'title' => 'Admin Dashboard | Blush and Bloom',
            'analytics' => $data,
            'orders' => $data['orders'],
            'messages' => $data['messages'],
            'customers' => $data['customers'],
            'products' => $products,
            'categories' => (array) config('shop.categories', []),
            'groups' => (array) config('shop.groups', []),
            'statuses' => OrderStatus::cases(),
            'settings' => Setting::allAsMap(),
            'topics' => (array) config('shop.topics', []),
            'currency' => $this->currency->current(),
            'baseUrl' => $request->getSchemeAndHttpHost(),
        ]);
    }

    public function createProduct(Request $request): RedirectResponse
    {
        $name = mb_substr(trim((string) $request->input('name', '')), 0, 120);
        $category = trim((string) $request->input('category', ''));
        $description = mb_substr(trim((string) $request->input('description', '')), 0, 500);
        $priceRaw = str_replace(',', '', trim((string) $request->input('price', '')));

        if ($name === '') {
            return $this->finish('danger', 'Enter a product name.', '#products');
        }

        $categories = (array) config('shop.categories', []);
        if (! array_key_exists($category, $categories)) {
            return $this->finish('danger', 'Choose a valid product category.', '#products');
        }

        if ($priceRaw === '' || ! is_numeric($priceRaw) || (float) $priceRaw <= 0) {
            return $this->finish('danger', 'Enter a valid price greater than 0.', '#products');
        }

        if ($description === '') {
            return $this->finish('danger', 'Enter a short product description.', '#products');
        }

        $baseSlug = Str::slug($name) ?: 'product';
        $slug = $baseSlug;
        $suffix = 2;
        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $suffix;
            $suffix++;
        }

        $imageUrl = '';
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            if ($file === null || ! $file->isValid()) {
                return $this->finish('danger', 'The image upload failed. Try another file.', '#products');
            }

            $mime = (string) ($file->getMimeType() ?? '');
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
            ];
            if (! isset($allowed[$mime])) {
                return $this->finish('danger', 'Upload a JPG, PNG, WebP, or GIF image.', '#products');
            }

            if ($file->getSize() > 5 * 1024 * 1024) {
                return $this->finish('danger', 'Image must be 5MB or smaller.', '#products');
            }

            $ext = $allowed[$mime];
            $filename = $slug . '.' . $ext;
            $dir = public_path('images/products');

            if ((is_dir($dir) && is_writable($dir)) || (! is_dir($dir) && @mkdir($dir, 0755, true))) {
                $file->move($dir, $filename);
                $imageUrl = '/images/products/' . $filename;
            } else {
                $raw = file_get_contents($file->getRealPath());
                if ($raw !== false) {
                    $imageUrl = 'data:' . $mime . ';base64,' . base64_encode($raw);
                }
            }
        }

        Product::query()->create([
            'slug' => $slug,
            'name' => $name,
            'category' => $category,
            'description' => $description,
            'price_cents' => (int) round((float) $priceRaw * 100),
            'image_url' => $imageUrl,
        ]);

        return $this->finish('success', 'Product "' . $name . '" added to the shop.', '#products');
    }

    public function deleteProduct(Request $request): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        $product = Product::query()->find($id);
        if ($product === null) {
            return $this->finish('danger', 'Product not found.', '#products');
        }

        if ($product->orderItems()->exists()) {
            return $this->finish('danger', 'Cannot remove "' . $product->name . '" because it is linked to existing orders.', '#products');
        }

        $name = $product->name;
        $imageUrl = (string) $product->image_url;
        $product->delete();

        if (str_starts_with($imageUrl, '/images/products/')) {
            $stillUsed = Product::query()->where('image_url', $imageUrl)->exists();
            $path = public_path(ltrim($imageUrl, '/'));
            if (! $stillUsed && is_file($path) && is_writable($path)) {
                @unlink($path);
            }
        }

        return $this->finish('success', 'Product "' . $name . '" removed.', '#products');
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
