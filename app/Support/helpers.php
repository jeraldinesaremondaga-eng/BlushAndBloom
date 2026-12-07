<?php

declare(strict_types=1);

use App\Services\CurrencyService;

if (! function_exists('money')) {
    function money(int $cents, ?string $currencyCode = null, ?float $exchangeRate = null): string
    {
        return app(CurrencyService::class)->format($cents, $currencyCode, $exchangeRate);
    }
}

if (! function_exists('shop_config')) {
    function shop_config(string $key, mixed $default = null): mixed
    {
        return config("shop.{$key}", $default);
    }
}

if (! function_exists('category_label')) {
    function category_label(string $category): string
    {
        return (string) config("shop.categories.{$category}.label", ucfirst($category));
    }
}

if (! function_exists('category_group')) {
    function category_group(string $category): string
    {
        return (string) config("shop.categories.{$category}.group", 'face');
    }
}

if (! function_exists('shop_asset')) {
    function shop_asset(string $file): string
    {
        $path = public_path('assets/' . $file);

        return '/assets/' . $file . (is_file($path) ? '?v=' . filemtime($path) : '');
    }
}

if (! function_exists('order_number')) {
    function order_number(int $id): string
    {
        return 'BB-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }
}
