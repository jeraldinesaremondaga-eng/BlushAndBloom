<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
    }

    public function test_storefront_pages_render_correctly(): void
    {
        $this->assertSame(60, Product::query()->count());

        $this->get('/')
            ->assertOk()
            ->assertSee('Five essentials')
            ->assertSee('Silk Veil Foundation');

        $this->get('/shop')
            ->assertOk()
            ->assertSee('Bloom Eau de Parfum')
            ->assertSee('Popular')
            ->assertSee('Latest')
            ->assertSee('Top Sales')
            ->assertSee('data-sort-price', false)
            ->assertDontSee('product-tag--trending', false)
            ->assertSee('product-tag--new', false);

        $this->get('/shop/silk-veil-foundation')
            ->assertOk()
            ->assertSee('Silk Veil Foundation')
            ->assertSee('Add to bag');

        $this->get('/shop/nonexistent-product')
            ->assertNotFound()
            ->assertSee("We can't find that page", false);
    }

    public function test_cart_currency_and_locations_endpoints(): void
    {
        $product = Product::query()->where('slug', 'silk-veil-foundation')->firstOrFail();

        $this->postJson('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('added', 'Silk Veil Foundation');

        $this->getJson('/cart/state')
            ->assertOk()
            ->assertJsonPath('count', 2);

        $this->postJson('/cart/set', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertOk()
            ->assertJsonPath('count', 1);

        $this->postJson('/currency', ['currency' => 'USD'])
            ->assertOk()
            ->assertJsonPath('currency.code', 'USD');

        $this->getJson('/api/locations/countries')
            ->assertOk()
            ->assertJsonStructure(['countries' => [['iso', 'name', 'phonecode']]]);

        $this->getJson('/api/locations/cities?country=PH&q=Manila')
            ->assertOk()
            ->assertJsonPath('country', 'PH')
            ->assertJsonFragment(['Manila']);

        $this->getJson('/api/locations/cities?country=PH&exact=Manila')
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('canonical', 'Manila');
    }

    public function test_checkout_order_confirmation_and_tracking_flow(): void
    {
        $product = Product::query()->where('slug', 'velvet-petal-lipstick')->firstOrFail();

        $this->get('/checkout')->assertRedirect('/shop');

        $this->postJson('/cart/add', [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertOk();

        $this->get('/checkout')
            ->assertOk()
            ->assertSee('Velvet Petal Lipstick');

        $this->post('/checkout', [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone' => '+63 917 123 4567',
            'email' => 'jane@example.com',
            'address' => '123 Bloom St',
            'country' => 'Philippines',
            'city' => 'Manila',
            'postcode' => '1000',
            'notes' => 'Leave at lobby',
            'delivery' => 'standard',
            'payment' => 'maya',
        ])->assertRedirect('/order/confirmed');

        $order = Order::with('items')->firstOrFail();
        $this->assertSame('Jane Doe', $order->customer_name);
        $this->assertSame('maya', $order->payment);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertCount(1, $order->items);

        $this->get('/order/confirmed')
            ->assertOk()
            ->assertSee(order_number((int) $order->id))
            ->assertSee('Thank you, Jane.');

        $this->get('/shop')
            ->assertOk()
            ->assertSee('product-tag--trending', false);

        $this->post('/track', [
            'order_ref' => order_number((int) $order->id),
            'email' => 'jane@example.com',
        ])->assertOk()
            ->assertSee(order_number((int) $order->id))
            ->assertSee('Order placed');

        $this->post('/track', [
            'order_ref' => 'BB-99999',
            'email' => 'jane@example.com',
        ])->assertOk()
            ->assertSee("We couldn't find an order matching those details.", false);
    }

    public function test_contact_and_admin_dashboard_operations(): void
    {
        $this->get('/contact')->assertOk();

        $this->post('/contact', [
            'name' => 'Maria',
            'email' => 'maria@example.com',
            'topic' => 'shade',
            'order_ref' => '',
            'message' => 'Which lipstick shade suits warm undertones?',
        ])->assertRedirect('/contact#write');

        $message = Message::query()->firstOrFail();
        $this->assertSame('Maria', $message->name);

        $this->get('/admin')->assertUnauthorized();

        $authHeaders = [
            'Authorization' => 'Basic ' . base64_encode('admin:' . config('shop.admin_password')),
        ];

        $this->withHeaders($authHeaders)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Admin dashboard')
            ->assertSee('Maria');

        $product = Product::query()->firstOrFail();
        $order = Order::query()->create([
            'customer_name' => 'Maria',
            'customer_email' => 'maria@example.com',
            'phone' => '+63 917 555 0101',
            'address' => '45 Rose Ave',
            'city' => 'Manila',
            'postcode' => '1000',
            'country' => 'Philippines',
            'delivery' => 'express',
            'payment' => 'gcash',
            'notes' => '',
            'subtotal_cents' => $product->price_cents,
            'shipping_cents' => 1200,
            'total_cents' => $product->price_cents + 1200,
            'currency_code' => 'PHP',
            'exchange_rate' => 58.0,
            'status' => OrderStatus::Pending,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price_cents' => $product->price_cents,
        ]);

        $this->withHeaders($authHeaders)
            ->post('/admin/orders/status', [
                'id' => $order->id,
                'status' => 'shipped',
                'tracking_carrier' => 'LBC',
                'tracking_number' => 'LBC-12345',
                'admin_note' => 'Packed',
            ])->assertRedirect('/admin#orders');

        $order->refresh();
        $this->assertSame(OrderStatus::Shipped, $order->status);
        $this->assertSame('LBC-12345', $order->tracking_number);

        $this->withHeaders($authHeaders)
            ->get("/admin/orders/{$order->id}/slip")
            ->assertOk()
            ->assertSee('Packing Slip')
            ->assertSee('LBC-12345');

        $this->withHeaders($authHeaders)
            ->post('/admin/messages/reply', [
                'id' => $message->id,
                'status' => 'replied',
                'admin_reply' => 'Try Velvet Petal!',
            ])->assertRedirect('/admin#inbox');

        $this->assertSame('replied', $message->fresh()->status);

        $this->withHeaders($authHeaders)
            ->post('/admin/integrations', [
                'webhook_url' => '',
                'default_carrier' => 'J&T Express',
                'store_notice' => 'Same-day dispatch',
            ])->assertRedirect('/admin#integrations');

        $this->assertSame('J&T Express', Setting::getValue('default_carrier'));

        $this->withHeaders($authHeaders)
            ->get('/admin/export/orders.csv')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=utf-8');

        $this->withHeaders($authHeaders)
            ->get('/admin/export/customers.csv')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=utf-8');

        $this->withHeaders($authHeaders)
            ->post('/admin/orders/delete', ['id' => $order->id])
            ->assertRedirect('/admin#orders');

        $this->assertNull(Order::query()->find($order->id));

        $this->withHeaders($authHeaders)
            ->post('/admin/messages/delete', ['id' => $message->id])
            ->assertRedirect('/admin#inbox');

        $this->assertNull(Message::query()->find($message->id));

        $this->withHeaders($authHeaders)
            ->post('/admin/products', [
                'name' => 'Velvet Rose Cheek Tint',
                'category' => 'blush',
                'price' => '24.50',
                'description' => 'A sheer liquid tint that melts into cheeks.',
                'image_url' => '',
            ])->assertRedirect('/admin#products');

        $created = Product::query()->where('slug', 'velvet-rose-cheek-tint')->firstOrFail();
        $this->assertSame(2450, $created->price_cents);

        $this->withHeaders($authHeaders)
            ->post('/admin/products/delete', ['id' => $created->id])
            ->assertRedirect('/admin#products');

        $this->assertNull(Product::query()->find($created->id));
    }
}
