<?php

declare(strict_types=1);

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ShopController::class, 'home'])->name('shop.home');
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{slug}', [ShopController::class, 'show'])->name('shop.show');

Route::get('/cart/state', [CartController::class, 'state'])->name('cart.state');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/set', [CartController::class, 'set'])->name('cart.set');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'place'])->name('checkout.place');
Route::get('/order/confirmed', [CheckoutController::class, 'confirmed'])->name('order.confirmed');

Route::get('/api/locations/countries', [LocationController::class, 'countries'])->name('locations.countries');
Route::get('/api/locations/cities', [LocationController::class, 'cities'])->name('locations.cities');

Route::post('/currency', [CurrencyController::class, 'update'])->name('currency.update');

Route::get('/track', [TrackController::class, 'show'])->name('track.show');
Route::post('/track', [TrackController::class, 'lookup'])->name('track.lookup');

Route::get('/contact', [ContactController::class, 'show'])->name('contact.show');
Route::post('/contact', [ContactController::class, 'send'])->name('contact.send');

Route::prefix('admin')->middleware('admin.auth')->name('admin.')->group(function (): void {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::post('/products', [AdminController::class, 'createProduct'])->name('products.create');
    Route::post('/products/delete', [AdminController::class, 'deleteProduct'])->name('products.delete');
    Route::post('/orders/status', [AdminController::class, 'updateOrder'])->name('orders.status');
    Route::post('/orders/delete', [AdminController::class, 'deleteOrder'])->name('orders.delete');
    Route::get('/orders/{order}/slip', [AdminController::class, 'packingSlip'])->name('orders.slip');
    Route::post('/messages/reply', [AdminController::class, 'replyMessage'])->name('messages.reply');
    Route::post('/messages/delete', [AdminController::class, 'deleteMessage'])->name('messages.delete');
    Route::post('/integrations', [AdminController::class, 'saveIntegrations'])->name('integrations.save');
    Route::post('/integrations/test-webhook', [AdminController::class, 'testWebhook'])->name('integrations.test');
    Route::get('/export/orders.csv', [AdminController::class, 'exportOrdersCsv'])->name('export.orders');
    Route::get('/export/customers.csv', [AdminController::class, 'exportCustomersCsv'])->name('export.customers');
});
