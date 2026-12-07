<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

class DatabaseBootstrapper
{
    private static bool $ready = false;

    public static function ensureReady(): void
    {
        if (self::$ready || app()->runningInConsole()) {
            return;
        }

        $connection = (string) config('database.default', 'sqlite');
        if ($connection === 'sqlite') {
            $database = (string) config('database.connections.sqlite.database');
            if ($database !== '' && $database !== ':memory:' && ! is_file($database)) {
                $dir = dirname($database);
                if (! is_dir($dir)) {
                    @mkdir($dir, 0777, true);
                }
                @touch($database);
            }
        }

        if (! Schema::hasTable('products')) {
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--class' => ProductSeeder::class, '--force' => true]);
        } elseif (! Product::query()->exists()) {
            Artisan::call('db:seed', ['--class' => ProductSeeder::class, '--force' => true]);
        }

        self::$ready = true;
    }
}
