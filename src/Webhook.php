<?php

declare(strict_types=1);

namespace App;

use App\Repository\SettingsRepository;

/**
 * Lightweight webhook notifier for Discord, Slack, or custom JSON endpoints.
 * Fails silently with a short timeout so store checkout and contact forms never stall.
 */
final class Webhook
{
    /** @param array<string, string> $fields */
    public static function notify(SettingsRepository $settings, string $event, string $title, array $fields): bool
    {
        $url = trim($settings->get('webhook_url'));
        if ($url === '') {
            return false;
        }
        $flagKey = $event === 'order.created' ? 'webhook_on_order' : 'webhook_on_message';
        if ($settings->get($flagKey, '1') !== '1') {
            return false;
        }
        $result = self::send($url, $event, $title, $fields);
        return $result['ok'];
    }

    /** @return array{ok: bool, message: string} */
    public static function test(string $url): array
    {
        return self::send($url, 'webhook.test', 'Blush and Bloom test notification', [
            'Store' => (string) config('brand', 'Blush and Bloom'),
            'Status' => 'Connected successfully',
            'Time (UTC)' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @param array<string, string> $fields
     * @return array{ok: bool, message: string}
     */
    private static function send(string $url, string $event, string $title, array $fields): array
    {
        $trimmed = trim($url);
        if (!filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return ['ok' => false, 'message' => 'Enter a valid http:// or https:// webhook URL.'];
        }
        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return ['ok' => false, 'message' => 'Webhook URL must start with http:// or https://.'];
        }
        if ($scheme === 'https' && !extension_loaded('openssl')) {
            return ['ok' => false, 'message' => 'Enable the PHP openssl extension to send HTTPS webhooks.'];
        }

        $host = strtolower((string) parse_url($trimmed, PHP_URL_HOST));
        if (str_contains($host, 'discord.com') || str_contains($host, 'discordapp.com')) {
            $embedFields = [];
            foreach ($fields as $name => $val) {
                $embedFields[] = ['name' => $name, 'value' => $val !== '' ? $val : '—', 'inline' => true];
            }
            $payload = [
                'username' => (string) config('brand', 'Blush and Bloom'),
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

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nUser-Agent: BlushAndBloom/1.0\r\n",
                'content' => (string) json_encode($payload, JSON_UNESCAPED_SLASHES),
                'timeout' => 2.5,
                'ignore_errors' => true,
            ],
        ]);

        $response = @file_get_contents($trimmed, false, $ctx);
        $statusLine = $http_response_header[0] ?? '';
        if ($response === false && $statusLine === '') {
            return ['ok' => false, 'message' => 'Could not reach webhook endpoint. Check the URL and network.'];
        }
        if (preg_match('/\s(2\d\d)\b/', $statusLine) === 1) {
            return ['ok' => true, 'message' => 'Webhook delivered (' . trim($statusLine) . ').'];
        }
        return ['ok' => false, 'message' => 'Webhook returned an error: ' . ($statusLine ?: 'no response')];
    }
}
