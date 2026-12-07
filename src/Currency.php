<?php

declare(strict_types=1);

namespace App;

/**
 * IP-based country and currency detection with exchange rate conversion.
 * Product prices in SQLite are stored in base USD cents and converted to the visitor's currency.
 */
final class Currency
{
    private const COUNTRY_TO_CURRENCY = [
        'PH' => 'PHP',
        'US' => 'USD', 'PR' => 'USD', 'GU' => 'USD', 'VI' => 'USD', 'AS' => 'USD', 'MP' => 'USD', 'EC' => 'USD', 'SV' => 'USD', 'PA' => 'USD',
        'GB' => 'GBP', 'IM' => 'GBP', 'JE' => 'GBP', 'GG' => 'GBP',
        'JP' => 'JPY',
        'SG' => 'SGD',
        'AU' => 'AUD', 'CX' => 'AUD', 'CC' => 'AUD', 'NF' => 'AUD',
        'CA' => 'CAD',
        'KR' => 'KRW',
        'MY' => 'MYR', 'BN' => 'SGD',
        'ID' => 'IDR',
        'TH' => 'THB',
        'VN' => 'VND',
        'IN' => 'INR',
        'HK' => 'HKD',
        'TW' => 'TWD',
        'CN' => 'CNY',
        'NZ' => 'NZD',
        'AE' => 'AED',
        'CH' => 'CHF', 'LI' => 'CHF',
        // Eurozone
        'AT' => 'EUR', 'BE' => 'EUR', 'CY' => 'EUR', 'DE' => 'EUR', 'EE' => 'EUR',
        'ES' => 'EUR', 'FI' => 'EUR', 'FR' => 'EUR', 'GR' => 'EUR', 'HR' => 'EUR',
        'IE' => 'EUR', 'IT' => 'EUR', 'LT' => 'EUR', 'LU' => 'EUR', 'LV' => 'EUR',
        'MT' => 'EUR', 'NL' => 'EUR', 'PT' => 'EUR', 'SI' => 'EUR', 'SK' => 'EUR',
        'AD' => 'EUR', 'MC' => 'EUR', 'SM' => 'EUR', 'VA' => 'EUR',
    ];

    /** @var ?array{code: string, symbol: string, rate: float, decimals: int, country_code: string, country_name: string} */
    private static ?array $active = null;

    /** @var ?array<string, float> */
    private static ?array $liveRates = null;

    /** @return array{code: string, symbol: string, rate: float, decimals: int, country_code: string, country_name: string} */
    public static function current(): array
    {
        if (self::$active !== null) {
            return self::$active;
        }

        $currencies = (array) config('currencies', []);
        if (isset($_SESSION['currency']) && is_array($_SESSION['currency'])) {
            $savedCode = (string) ($_SESSION['currency']['code'] ?? '');
            if (isset($currencies[$savedCode])) {
                self::$active = self::buildState(
                    $savedCode,
                    (string) ($_SESSION['currency']['country_code'] ?? ''),
                    (string) ($_SESSION['currency']['country_name'] ?? '')
                );
                return self::$active;
            }
        }

        $geo = self::detectGeoFromRequest();
        $countryCode = $geo['country_code'];
        $countryName = $geo['country_name'];
        $currencyCode = '';

        if ($geo['currency'] !== '' && isset($currencies[$geo['currency']])) {
            $currencyCode = $geo['currency'];
        } elseif ($countryCode !== '' && isset(self::COUNTRY_TO_CURRENCY[$countryCode])) {
            $currencyCode = self::COUNTRY_TO_CURRENCY[$countryCode];
        } elseif ($countryCode !== '') {
            // Country detected outside mapped currencies -> default to USD for international visitors
            $currencyCode = 'USD';
        } else {
            // Offline / detection unavailable -> fallback currency from config
            $currencyCode = (string) config('fallback_currency', 'PHP');
            if ($countryName === '') {
                $countryName = (string) config('default_country', 'Philippines');
            }
            if ($countryCode === '' && $currencyCode === 'PHP') {
                $countryCode = 'PH';
            }
        }

        if (!isset($currencies[$currencyCode])) {
            $currencyCode = 'USD';
        }

        self::$active = self::buildState($currencyCode, $countryCode, $countryName);
        $_SESSION['currency'] = [
            'code' => self::$active['code'],
            'country_code' => self::$active['country_code'],
            'country_name' => self::$active['country_name'],
        ];

        return self::$active;
    }

    public static function set(string $code): bool
    {
        $code = strtoupper(trim($code));
        $currencies = (array) config('currencies', []);
        if (!isset($currencies[$code])) {
            return false;
        }

        $current = self::current();
        self::$active = self::buildState($code, $current['country_code'], $current['country_name']);
        $_SESSION['currency'] = [
            'code' => $code,
            'country_code' => $current['country_code'],
            'country_name' => $current['country_name'],
        ];
        return true;
    }

    public static function setForCountry(string $countryIso, string $countryName = ''): void
    {
        $iso = strtoupper(trim($countryIso));
        $currencies = (array) config('currencies', []);
        $code = self::COUNTRY_TO_CURRENCY[$iso] ?? 'USD';
        if (!isset($currencies[$code])) {
            $code = 'USD';
        }
        self::$active = self::buildState($code, $iso, $countryName);
        $_SESSION['currency'] = [
            'code' => $code,
            'country_code' => $iso,
            'country_name' => $countryName,
        ];
    }

    public static function format(int $usdCents, ?string $codeOverride = null, ?float $rateOverride = null): string
    {
        $currencies = (array) config('currencies', []);
        if ($codeOverride !== null && isset($currencies[$codeOverride])) {
            $meta = $currencies[$codeOverride];
            $symbol = (string) $meta['symbol'];
            $decimals = (int) ($meta['decimals'] ?? 2);
            $rate = $rateOverride !== null && $rateOverride > 0
                ? $rateOverride
                : self::rateFor($codeOverride);
        } else {
            $cur = self::current();
            $symbol = $cur['symbol'];
            $decimals = $cur['decimals'];
            $rate = $rateOverride !== null && $rateOverride > 0 ? $rateOverride : $cur['rate'];
        }

        $converted = ($usdCents / 100) * $rate;
        if ($decimals === 0) {
            $converted = round($converted);
        }
        return $symbol . number_format($converted, $decimals);
    }

    public static function defaultCountry(): string
    {
        $cur = self::current();
        if ($cur['country_name'] !== '') {
            return $cur['country_name'];
        }
        return (string) config('default_country', 'Philippines');
    }

    /** @return array{code: string, symbol: string, rate: float, decimals: int, country_code: string, country_name: string} */
    private static function buildState(string $code, string $countryCode, string $countryName): array
    {
        $currencies = (array) config('currencies', []);
        $meta = $currencies[$code] ?? ['symbol' => '$', 'rate' => 1.0, 'decimals' => 2];

        return [
            'code' => $code,
            'symbol' => (string) $meta['symbol'],
            'rate' => self::rateFor($code),
            'decimals' => (int) ($meta['decimals'] ?? 2),
            'country_code' => $countryCode,
            'country_name' => $countryName,
        ];
    }

    private static function rateFor(string $code): float
    {
        if ($code === 'USD') {
            return 1.0;
        }
        $live = self::liveRates();
        if (isset($live[$code]) && is_numeric($live[$code]) && (float) $live[$code] > 0) {
            return (float) $live[$code];
        }
        $fallback = (float) config("currencies.{$code}.rate", 1.0);
        return $fallback > 0 ? $fallback : 1.0;
    }

    /** @return array<string, float> */
    private static function liveRates(): array
    {
        if (self::$liveRates !== null) {
            return self::$liveRates;
        }

        $cacheFile = dirname(__DIR__) . '/storage/exchange-rates.json';
        $maxAgeSeconds = 12 * 3600;

        if (is_file($cacheFile) && (time() - (int) filemtime($cacheFile)) < $maxAgeSeconds) {
            $decoded = json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($decoded) && isset($decoded['rates']) && is_array($decoded['rates'])) {
                self::$liveRates = $decoded['rates'];
                return self::$liveRates;
            }
        }

        // Only attempt HTTPS live rate fetch if openssl extension is enabled
        if (extension_loaded('openssl')) {
            $ctx = stream_context_create([
                'http' => [
                    'timeout' => 2,
                    'header' => "User-Agent: BlushAndBloom/1.0\r\n",
                ],
            ]);
            $raw = @file_get_contents('https://open.er-api.com/v6/latest/USD', false, $ctx);
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && ($decoded['result'] ?? '') === 'success' && isset($decoded['rates']) && is_array($decoded['rates'])) {
                    self::$liveRates = $decoded['rates'];
                    @file_put_contents($cacheFile, json_encode(['fetched_at' => time(), 'rates' => self::$liveRates]));
                    return self::$liveRates;
                }
            }
        }

        self::$liveRates = [];
        return self::$liveRates;
    }

    /** @return array{country_code: string, country_name: string, currency: string} */
    private static function detectGeoFromRequest(): array
    {
        // 1. Fast CDN / reverse-proxy country headers (Cloudflare, Vercel, etc.)
        foreach (['HTTP_CF_IPCOUNTRY', 'HTTP_X_VERCEL_IP_COUNTRY', 'HTTP_X_COUNTRY_CODE'] as $header) {
            $val = strtoupper(trim((string) ($_SERVER[$header] ?? '')));
            if ($val !== '' && strlen($val) === 2 && $val !== 'XX' && $val !== 'T1') {
                return ['country_code' => $val, 'country_name' => '', 'currency' => ''];
            }
        }

        // 2. Resolve visitor IP (for local loopback/LAN, query without IP so host public IP is detected)
        $ip = self::visitorIp();
        $isPublic = $ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;

        $ctx = stream_context_create([
            'http' => [
                'timeout' => 2,
                'header' => "User-Agent: BlushAndBloom/1.0\r\n",
            ],
        ]);

        // Primary: ip-api.com (works over HTTP even without PHP openssl enabled)
        $ipApiUrl = $isPublic
            ? 'http://ip-api.com/json/' . rawurlencode($ip) . '?fields=status,country,countryCode,currency'
            : 'http://ip-api.com/json/?fields=status,country,countryCode,currency';

        $raw = @file_get_contents($ipApiUrl, false, $ctx);
        if (is_string($raw) && $raw !== '') {
            $data = json_decode($raw, true);
            if (is_array($data) && ($data['status'] ?? '') === 'success') {
                return [
                    'country_code' => strtoupper(trim((string) ($data['countryCode'] ?? ''))),
                    'country_name' => trim((string) ($data['country'] ?? '')),
                    'currency' => strtoupper(trim((string) ($data['currency'] ?? ''))),
                ];
            }
        }

        // Secondary: ipwho.is (when openssl is enabled)
        if (extension_loaded('openssl')) {
            $ipWhoUrl = $isPublic ? 'https://ipwho.is/' . rawurlencode($ip) : 'https://ipwho.is/';
            $raw2 = @file_get_contents($ipWhoUrl, false, $ctx);
            if (is_string($raw2) && $raw2 !== '') {
                $data2 = json_decode($raw2, true);
                if (is_array($data2) && ($data2['success'] ?? false) === true) {
                    return [
                        'country_code' => strtoupper(trim((string) ($data2['country_code'] ?? ''))),
                        'country_name' => trim((string) ($data2['country'] ?? '')),
                        'currency' => strtoupper(trim((string) ($data2['currency']['code'] ?? ''))),
                    ];
                }
            }
        }

        return ['country_code' => '', 'country_name' => '', 'currency' => ''];
    }

    private static function visitorIp(): string
    {
        $forwarded = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
        if ($forwarded !== '') {
            $first = trim(explode(',', $forwarded)[0] ?? '');
            if (filter_var($first, FILTER_VALIDATE_IP) !== false) {
                return $first;
            }
        }
        $remote = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        return filter_var($remote, FILTER_VALIDATE_IP) !== false ? $remote : '';
    }
}
