<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\CartService;
use App\Services\CurrencyService;
use App\Services\DatabaseBootstrapper;
use App\Services\LocationService;
use App\Services\ShippingService;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrencyService::class);
        $this->app->scoped(CartService::class);
        $this->app->singleton(LocationService::class);
        $this->app->singleton(ShippingService::class);
    }

    public function boot(): void
    {
        if (isset($_ENV['VERCEL']) || getenv('VERCEL')) {
            URL::forceScheme('https');
        }

        DatabaseBootstrapper::ensureReady();

        View::composer('layouts.app', function ($view): void {
            $currency = app(CurrencyService::class)->current();
            $cartState = app(CartService::class)->state();

            $view->with([
                'activeCurrency' => $currency,
                'allCurrencies' => (array) config('shop.currencies', []),
                'cartState' => $cartState,
            ]);
        });
    }
}
