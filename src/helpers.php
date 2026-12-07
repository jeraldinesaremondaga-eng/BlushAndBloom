<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money(int $cents, ?string $currencyCode = null, ?float $exchangeRate = null): string
{
    return App\Currency::format($cents, $currencyCode, $exchangeRate);
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

/** Reads a value from src/config.php using dot notation, e.g. config('shipping.standard.cents'). */
function config(string $key, mixed $default = null): mixed
{
    static $settings = null;
    $settings ??= require __DIR__ . '/config.php';
    $value = $settings;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function category_label(string $category): string
{
    return (string) config("categories.{$category}.label", ucfirst($category));
}

/** The shop section (face, lips, skin...) a product type belongs to. */
function category_group(string $category): string
{
    return (string) config("categories.{$category}.group", 'face');
}

/** Adds a version to asset URLs so a rebuilt file is never served from the browser cache. */
function asset(string $file): string
{
    $path = dirname(__DIR__) . '/public/assets/' . $file;
    return '/assets/' . $file . (is_file($path) ? '?v=' . filemtime($path) : '');
}

function order_number(int $id): string
{
    return 'BB-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

/** Sends the visitor back to the page they came from, keeping only the path so it can't leave the site. */
function back(string $fallback): never
{
    $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    $path = (string) parse_url($referer, PHP_URL_PATH);
    $query = (string) parse_url($referer, PHP_URL_QUERY);
    if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
        redirect($fallback);
    }
    redirect($path . ($query !== '' ? '?' . $query : ''));
}

function wants_json(): bool
{
    return str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

/** Loads KEY=VALUE lines from a .env file into the environment. */
function load_env(string $file): void
{
    if (!is_file($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("{$key}={$value}");
        }
    }
}
