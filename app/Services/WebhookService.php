<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class WebhookService
{
    public function notify(string $event, string $title, array $fields): bool
    {
        $url = trim(Setting::getValue('webhook_url'));
        if ($url === '') {
            return false;
        }

        $flagKey = $event === 'order.created' ? 'webhook_on_order' : 'webhook_on_message';
        if (Setting::getValue($flagKey, '1') !== '1') {
            return false;
        }

        return $this->send($url, $event, $title, $fields)['ok'];
    }

    public function test(string $url): array
    {
        return $this->send($url, 'webhook.test', 'Blush and Bloom test notification', [
            'Store' => (string) config('shop.brand', 'Blush and Bloom'),
            'Status' => 'Connected successfully',
            'Time (UTC)' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    private function send(string $url, string $event, string $title, array $fields): array
    {
        $trimmed = trim($url);
        if (! filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return ['ok' => false, 'message' => 'Enter a valid http:// or https:// webhook URL.'];
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return ['ok' => false, 'message' => 'Webhook URL must start with http:// or https://.'];
        }

        if ($scheme === 'https' && ! extension_loaded('openssl')) {
            return ['ok' => false, 'message' => 'Enable the PHP openssl extension to send HTTPS webhooks.'];
        }

        $host = strtolower((string) parse_url($trimmed, PHP_URL_HOST));
        if (str_contains($host, 'discord.com') || str_contains($host, 'discordapp.com')) {
            $embedFields = [];
            foreach ($fields as $name => $val) {
                $embedFields[] = ['name' => $name, 'value' => $val !== '' ? $val : '—', 'inline' => true];
            }
            $payload = [
                'username' => (string) config('shop.brand', 'Blush and Bloom'),
                'embeds' => [[
                    'title' => $title,
                    'color' => 0xC2255F,
                    'fields' => $embedFields,
                    'timestamp' => gmdate('c'),
                ]],
            ];
        } elseif (str_contains($host, 'hooks.slack.com')) {
            $lines = ["*{$title}*"];
            foreach ($fields as $name => $val) {
                $lines[] = "• *{$name}:* {$val}";
            }
            $payload = ['text' => implode("\n", $lines)];
        } else {
            $payload = [
                'event' => $event,
                'title' => $title,
                'fields' => $fields,
                'timestamp' => gmdate('c'),
            ];
        }

        try {
            $response = Http::timeout(2.5)
                ->withHeaders(['User-Agent' => 'BlushAndBloom/1.0'])
                ->post($trimmed, $payload);

            if ($response->successful()) {
                return ['ok' => true, 'message' => 'Webhook delivered (HTTP ' . $response->status() . ').'];
            }

            return ['ok' => false, 'message' => 'Webhook returned an error: HTTP ' . $response->status()];
        } catch (\Throwable) {
            return ['ok' => false, 'message' => 'Could not reach webhook endpoint. Check the URL and network.'];
        }
    }
}
