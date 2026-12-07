<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;

class CurrencyService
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
        'AT' => 'EUR', 'BE' => 'EUR', 'CY' => 'EUR', 'DE' => 'EUR', 'EE' => 'EUR',
        'ES' => 'EUR', 'FI' => 'EUR', 'FR' => 'EUR', 'GR' => 'EUR', 'HR' => 'EUR',
        'IE' => 'EUR', 'IT' => 'EUR', 'LT' => 'EUR', 'LU' => 'EUR', 'LV' => 'EUR',
        'MT' => 'EUR', 'NL' => 'EUR', 'PT' => 'EUR', 'SI' => 'EUR', 'SK' => 'EUR',
        'AD' => 'EUR', 'MC' => 'EUR', 'SM' => 'EUR', 'VA' => 'EUR',
    ];

    private ?array $active = null;

    private static ?array $liveRates = null;

    public function current(): array
    {
        if ($this->active !== null) {
            return $this->active;
        }

        $currencies = (array) config('shop.currencies', []);
        $saved = session('currency');
        if (is_array($saved)) {
            $savedCode = (string) ($saved['code'] ?? '');
            if (isset($currencies[$savedCode])) {
                $this->active = $this->buildState(
                    $savedCode,
                    (string) ($saved['country_code'] ?? ''),
                    (string) ($saved['country_name'] ?? ''),
                );

                return $this->active;
            }
        }

        $geo = $this->detectGeoFromRequest();
        $countryCode = $geo['country_code'];
        $countryName = $geo['country_name'];
        $currencyCode = '';

        if ($geo['currency'] !== '' && isset($currencies[$geo['currency']])) {
            $currencyCode = $geo['currency'];
        } elseif ($countryCode !== '' && isset(self::COUNTRY_TO_CURRENCY[$countryCode])) {
            $currencyCode = self::COUNTRY_TO_CURRENCY[$countryCode];
        } elseif ($countryCode !== '') {
            $currencyCode = 'USD';
        } else {
            $currencyCode = (string) config('shop.fallback_currency', 'PHP');
            if ($countryName === '') {
                $countryName = (string) config('shop.default_country', 'Philippines');
            }
            if ($countryCode === '' && $currencyCode === 'PHP') {
                $countryCode = 'PH';
            }
        }

        if (! isset($currencies[$currencyCode])) {
            $currencyCode = 'USD';
        }

        $this->active = $this->buildState($currencyCode, $countryCode, $countryName);
        session()->put('currency', [
            'code' => $this->active['code'],
            'country_code' => $this->active['country_code'],
            'country_name' => $this->active['country_name'],
        ]);

        return $this->active;
    }

    public function set(string $code): bool
    {
        $code = strtoupper(trim($code));
        $currencies = (array) config('shop.currencies', []);
        if (! isset($currencies[$code])) {
            return false;
        }

        $current = $this->current();
        $this->active = $this->buildState($code, $current['country_code'], $current['country_name']);
        session()->put('currency', [
            'code' => $code,
            'country_code' => $current['country_code'],
            'country_name' => $current['country_name'],
        ]);

        return true;
    }

    public function setForCountry(string $countryIso, string $countryName = ''): void
    {
        $iso = strtoupper(trim($countryIso));
        $currencies = (array) config('shop.currencies', []);
        $code = self::COUNTRY_TO_CURRENCY[$iso] ?? 'USD';
        if (! isset($currencies[$code])) {
            $code = 'USD';
        }

        $this->active = $this->buildState($code, $iso, $countryName);
        session()->put('currency', [
            'code' => $code,
            'country_code' => $iso,
            'country_name' => $countryName,
        ]);
    }

    public function format(int $usdCents, ?string $codeOverride = null, ?float $rateOverride = null): string
    {
        $currencies = (array) config('shop.currencies', []);
        if ($codeOverride !== null && isset($currencies[$codeOverride])) {
            $meta = $currencies[$codeOverride];
            $symbol = (string) $meta['symbol'];
            $decimals = (int) ($meta['decimals'] ?? 2);
            $rate = $rateOverride !== null && $rateOverride > 0
                ? $rateOverride
                : $this->rateFor($codeOverride);
        } else {
            $cur = $this->current();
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

    public function defaultCountry(): string
    {
        $cur = $this->current();
        if ($cur['country_name'] !== '') {
            return $cur['country_name'];
        }

        return (string) config('shop.default_country', 'Philippines');
    }

    private function buildState(string $code, string $countryCode, string $countryName): array
    {
        $currencies = (array) config('shop.currencies', []);
        $meta = $currencies[$code] ?? ['symbol' => '$', 'rate' => 1.0, 'decimals' => 2];

        return [
            'code' => $code,
            'symbol' => (string) $meta['symbol'],
            'rate' => $this->rateFor($code),
            'decimals' => (int) ($meta['decimals'] ?? 2),
            'country_code' => $countryCode,
            'country_name' => $countryName,
        ];
    }

    private function rateFor(string $code): float
    {
        if ($code === 'USD') {
            return 1.0;
        }

        $live = $this->liveRates();
        if (isset($live[$code]) && is_numeric($live[$code]) && (float) $live[$code] > 0) {
            return (float) $live[$code];
        }

        $fallback = (float) config("shop.currencies.{$code}.rate", 1.0);

        return $fallback > 0 ? $fallback : 1.0;
    }

    private function liveRates(): array
    {
        if (self::$liveRates !== null) {
            return self::$liveRates;
        }

        if (app()->runningUnitTests()) {
            self::$liveRates = [];

            return self::$liveRates;
        }

        $cacheFile = $this->ratesCachePath();
        $maxAgeSeconds = 12 * 3600;

        if (is_file($cacheFile) && (time() - (int) filemtime($cacheFile)) < $maxAgeSeconds) {
            $decoded = json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($decoded) && isset($decoded['rates']) && is_array($decoded['rates'])) {
                self::$liveRates = $decoded['rates'];

                return self::$liveRates;
            }
        }

        if (extension_loaded('openssl')) {
            try {
                $response = Http::timeout(2)
                    ->withHeaders(['User-Agent' => 'BlushAndBloom/1.0'])
                    ->get('https://open.er-api.com/v6/latest/USD');

                if ($response->successful()) {
                    $decoded = $response->json();
                    if (is_array($decoded) && ($decoded['result'] ?? '') === 'success' && isset($decoded['rates']) && is_array($decoded['rates'])) {
                        self::$liveRates = $decoded['rates'];
                        @file_put_contents($cacheFile, json_encode(['fetched_at' => time(), 'rates' => self::$liveRates]));

                        return self::$liveRates;
                    }
                }
            } catch (\Throwable) {
            }
        }

        self::$liveRates = [];

        return self::$liveRates;
    }

    private function ratesCachePath(): string
    {
        if (isset($_ENV['VERCEL']) || getenv('VERCEL')) {
            return '/tmp/exchange-rates.json';
        }

        return storage_path('exchange-rates.json');
    }

    private function detectGeoFromRequest(): array
    {
        $request = request();

        foreach (['CF-IPCountry', 'X-Vercel-IP-Country', 'X-Country-Code'] as $header) {
            $val = strtoupper(trim((string) $request->header($header, '')));
            if ($val !== '' && strlen($val) === 2 && $val !== 'XX' && $val !== 'T1') {
                return ['country_code' => $val, 'country_name' => '', 'currency' => ''];
            }
        }

        if (app()->runningUnitTests()) {
            return ['country_code' => '', 'country_name' => '', 'currency' => ''];
        }

        $ip = (string) $request->ip();
        $isPublic = $ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;

        try {
            $ipApiUrl = $isPublic
                ? 'http://ip-api.com/json/' . rawurlencode($ip) . '?fields=status,country,countryCode,currency'
                : 'http://ip-api.com/json/?fields=status,country,countryCode,currency';

            $response = Http::timeout(2)
                ->withHeaders(['User-Agent' => 'BlushAndBloom/1.0'])
                ->get($ipApiUrl);

            if ($response->successful()) {
                $data = $response->json();
                if (is_array($data) && ($data['status'] ?? '') === 'success') {
                    return [
                        'country_code' => strtoupper(trim((string) ($data['countryCode'] ?? ''))),
                        'country_name' => trim((string) ($data['country'] ?? '')),
                        'currency' => strtoupper(trim((string) ($data['currency'] ?? ''))),
                    ];
                }
            }
        } catch (\Throwable) {
        }

        if (extension_loaded('openssl')) {
            try {
                $ipWhoUrl = $isPublic ? 'https://ipwho.is/' . rawurlencode($ip) : 'https://ipwho.is/';
                $response2 = Http::timeout(2)
                    ->withHeaders(['User-Agent' => 'BlushAndBloom/1.0'])
                    ->get($ipWhoUrl);

                if ($response2->successful()) {
                    $data2 = $response2->json();
                    if (is_array($data2) && ($data2['success'] ?? false) === true) {
                        return [
                            'country_code' => strtoupper(trim((string) ($data2['country_code'] ?? ''))),
                            'country_name' => trim((string) ($data2['country'] ?? '')),
                            'currency' => strtoupper(trim((string) ($data2['currency']['code'] ?? ''))),
                        ];
                    }
                }
            } catch (\Throwable) {
            }
        }

        return ['country_code' => '', 'country_name' => '', 'currency' => ''];
    }
}
