<?php

declare(strict_types=1);

namespace App\Controller;

use App\AdminAnalytics;
use App\Currency;
use App\Flash;
use App\OrderStatus;
use App\Repository\MessageRepository;
use App\Repository\OrderRepository;
use App\Repository\SettingsRepository;
use App\View;
use App\Webhook;

final class AdminController
{
    public function __construct(
        private View $view,
        private OrderRepository $orders,
        private MessageRepository $messages,
        private SettingsRepository $settings,
        private Flash $flash,
    ) {
    }

    public function index(): void
    {
        $orders = $this->orders->all();
        $messages = $this->messages->all();
        $analytics = AdminAnalytics::build($orders, $messages);

        $this->view->render('admin', [
            'title' => 'Admin Dashboard | Blush and Bloom',
            'analytics' => $analytics,
            'orders' => $analytics['orders'],
            'messages' => $analytics['messages'],
            'customers' => $analytics['customers'],
            'statuses' => OrderStatus::cases(),
            'settings' => $this->settings->all(),
            'topics' => ContactController::TOPICS,
            'currency' => Currency::current(),
        ]);
    }

    public function updateOrder(): void
    {
        $status = OrderStatus::tryFrom((string) ($_POST['status'] ?? ''));
        if ($status === null) {
            $this->finish('danger', 'Choose a valid order status.', '#orders');
        }
        $carrier = mb_substr(trim((string) ($_POST['tracking_carrier'] ?? '')), 0, 60);
        $tracking = mb_substr(trim((string) ($_POST['tracking_number'] ?? '')), 0, 80);
        $note = mb_substr(trim((string) ($_POST['admin_note'] ?? '')), 0, 300);

        $this->orders->updateFulfillment($this->postedId(), $status, $carrier, $tracking, $note);
        $this->finish('success', 'Order ' . order_number($this->postedId()) . ' updated.', '#orders');
    }

    public function deleteOrder(): void
    {
        $this->orders->delete($this->postedId());
        $this->finish('success', 'Order deleted.', '#orders');
    }

    public function packingSlip(string $id): void
    {
        $order = ctype_digit($id) ? $this->orders->find((int) $id) : null;
        if ($order === null) {
            http_response_code(404);
            exit('Order not found.');
        }
        require dirname(__DIR__, 2) . '/views/packing-slip.php';
    }

    public function replyMessage(): void
    {
        $id = $this->postedId();
        $status = (string) ($_POST['status'] ?? 'replied');
        $reply = mb_substr(trim((string) ($_POST['admin_reply'] ?? '')), 0, 2000);
        $this->messages->updateTicket($id, $status, $reply);
        $this->finish('success', 'Support ticket updated.', '#inbox');
    }

    public function deleteMessage(): void
    {
        $this->messages->delete($this->postedId());
        $this->finish('success', 'Message deleted.', '#inbox');
    }

    public function saveIntegrations(): void
    {
        $webhookUrl = trim((string) ($_POST['webhook_url'] ?? ''));
        if ($webhookUrl !== '' && !filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
            $this->finish('danger', 'Enter a valid webhook URL starting with http:// or https://.', '#integrations');
        }

        $this->settings->set('webhook_url', $webhookUrl);
        $this->settings->set('webhook_on_order', isset($_POST['webhook_on_order']) ? '1' : '0');
        $this->settings->set('webhook_on_message', isset($_POST['webhook_on_message']) ? '1' : '0');
        $this->settings->set('default_carrier', mb_substr(trim((string) ($_POST['default_carrier'] ?? '')), 0, 60));
        $this->settings->set('store_notice', mb_substr(trim((string) ($_POST['store_notice'] ?? '')), 0, 240));

        $this->finish('success', 'Integration settings saved.', '#integrations');
    }

    public function testWebhook(): void
    {
        $url = trim((string) ($_POST['webhook_url'] ?? $this->settings->get('webhook_url')));
        if ($url === '') {
            $this->finish('danger', 'Save or enter a webhook URL first before testing.', '#integrations');
        }
        $result = Webhook::test($url);
        $this->finish($result['ok'] ? 'success' : 'danger', $result['message'], '#integrations');
    }

    public function exportOrdersCsv(): void
    {
        $orders = $this->orders->all();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="blush-and-bloom-orders-' . gmdate('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        if ($out === false) {
            exit;
        }
        // UTF-8 BOM for clean Excel opening
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'Order No', 'Placed (UTC)', 'Customer', 'Email', 'Phone',
            'Address', 'City', 'Postcode', 'Country', 'Items',
            'Payment', 'Delivery', 'Currency', 'Subtotal', 'Shipping', 'Total',
            'Status', 'Courier', 'Tracking Number', 'Customer Notes', 'Admin Note',
        ], ',', '"', '');

        foreach ($orders as $order) {
            $cur = (string) ($order['currency_code'] ?? 'USD');
            $rate = isset($order['exchange_rate']) && (float) $order['exchange_rate'] > 0 ? (float) $order['exchange_rate'] : null;
            $itemsSummary = implode('; ', array_map(
                static fn (array $it): string => (int) $it['quantity'] . 'x ' . $it['product_name'],
                $order['items'],
            ));
            fputcsv($out, [
                order_number((int) $order['id']),
                $order['created_at'],
                $order['customer_name'],
                $order['customer_email'],
                $order['phone'],
                $order['address'],
                $order['city'],
                $order['postcode'],
                $order['country'],
                $itemsSummary,
                (string) config("payment.{$order['payment']}.label", $order['payment']),
                (string) config("shipping.{$order['delivery']}.label", $order['delivery']),
                $cur,
                money((int) $order['subtotal_cents'], $cur, $rate),
                money((int) $order['shipping_cents'], $cur, $rate),
                money((int) $order['total_cents'], $cur, $rate),
                ucfirst((string) $order['status']),
                $order['tracking_carrier'] ?? '',
                $order['tracking_number'] ?? '',
                $order['notes'] ?? '',
                $order['admin_note'] ?? '',
            ], ',', '"', '');
        }
        fclose($out);
        exit;
    }

    public function exportCustomersCsv(): void
    {
        $analytics = AdminAnalytics::build($this->orders->all(), $this->messages->all());
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="blush-and-bloom-customers-' . gmdate('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        if ($out === false) {
            exit;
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
                money((int) $c['total_spend_cents']),
                count($c['messages']),
                $c['last_activity'],
            ], ',', '"', '');
        }
        fclose($out);
        exit;
    }

    private function postedId(): int
    {
        return (int) ($_POST['id'] ?? 0);
    }

    private function finish(string $type, string $message, string $hash = ''): never
    {
        $this->flash->set($type, $message);
        redirect('/admin' . $hash);
    }
}
