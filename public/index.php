<?php

declare(strict_types=1);

$root = dirname(__DIR__);

foreach (['pdo_sqlite', 'mbstring'] as $extension) {
    if (!extension_loaded($extension)) {
        http_response_code(500);
        exit("The {$extension} PHP extension is not enabled. Double-click \"Start Blush and Bloom.bat\" and it will fix this for you.");
    }
}

spl_autoload_register(static function (string $class) use ($root): void {
    $file = $root . '/src/' . str_replace(['App\\', '\\'], ['', '/'], $class) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require $root . '/src/helpers.php';
load_env($root . '/.env');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

$pdo = (new App\Database($root . '/storage/shop.sqlite', $root . '/database/schema.sql'))->pdo();
$locations = new App\Locations($root . '/database/locations.sqlite');
$flash = new App\Flash();
$csrf = new App\Csrf();
$adminGuard = new App\AdminGuard(getenv('ADMIN_PASSWORD') ?: 'bloom');

$products = new App\Repository\ProductRepository($pdo);
$orders = new App\Repository\OrderRepository($pdo);
$messages = new App\Repository\MessageRepository($pdo);
$settings = new App\Repository\SettingsRepository($pdo);
$cart = new App\Cart($products);
$view = new App\View($root . '/views', $flash, $csrf, $cart);

$shopController = new App\Controller\ShopController($view, $products);
$cartController = new App\Controller\CartController($cart, $products, $flash);
$checkoutController = new App\Controller\CheckoutController($view, $cart, $orders, $flash, $locations, $settings);
$locationController = new App\Controller\LocationController($locations);
$trackController = new App\Controller\TrackController($view, $orders, $settings);
$contactController = new App\Controller\ContactController($view, $messages, $flash, $settings);
$adminController = new App\Controller\AdminController($view, $orders, $messages, $settings, $flash);

$router = new App\Router(static function () use ($view): void {
    http_response_code(404);
    $view->render('not-found', ['title' => 'Page not found | Blush and Bloom']);
});

$router->before(static function (string $method, string $path) use ($csrf, $adminGuard): void {
    if ($method === 'POST') {
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!$csrf->verify($token)) {
            if (wants_json()) {
                json_response(['error' => 'Your session expired. Refresh the page and try again.'], 419);
            }
            http_response_code(419);
            exit('Your session expired. Go back, refresh the page, and try again.');
        }
    }
    if (str_starts_with($path, '/admin')) {
        $adminGuard->authorize();
    }
});

$router->add('GET', '/', [$shopController, 'home']);
$router->add('GET', '/shop', [$shopController, 'index']);
$router->add('GET', '/shop/{slug}', [$shopController, 'show']);
$router->add('GET', '/cart/state', [$cartController, 'state']);
$router->add('POST', '/cart/add', [$cartController, 'add']);
$router->add('POST', '/cart/set', [$cartController, 'set']);
$router->add('GET', '/checkout', [$checkoutController, 'show']);
$router->add('POST', '/checkout', [$checkoutController, 'place']);
$router->add('GET', '/api/locations/countries', [$locationController, 'countries']);
$router->add('GET', '/api/locations/cities', [$locationController, 'cities']);
$router->add('POST', '/currency', static function (): void {
    $code = (string) ($_POST['currency'] ?? '');
    if ($code !== '') {
        App\Currency::set($code);
    } elseif (!empty($_POST['country'])) {
        App\Currency::setForCountry((string) $_POST['country'], (string) ($_POST['country_name'] ?? ''));
    }
    if (wants_json()) {
        json_response(['currency' => App\Currency::current()]);
    }
    back('/shop');
});
$router->add('GET', '/order/confirmed', [$checkoutController, 'confirmed']);
$router->add('GET', '/track', [$trackController, 'show']);
$router->add('POST', '/track', [$trackController, 'lookup']);
$router->add('GET', '/contact', [$contactController, 'show']);
$router->add('POST', '/contact', [$contactController, 'send']);
$router->add('GET', '/admin', [$adminController, 'index']);
$router->add('POST', '/admin/orders/status', [$adminController, 'updateOrder']);
$router->add('POST', '/admin/orders/delete', [$adminController, 'deleteOrder']);
$router->add('GET', '/admin/orders/{id}/slip', [$adminController, 'packingSlip']);
$router->add('POST', '/admin/messages/reply', [$adminController, 'replyMessage']);
$router->add('POST', '/admin/messages/delete', [$adminController, 'deleteMessage']);
$router->add('POST', '/admin/integrations', [$adminController, 'saveIntegrations']);
$router->add('POST', '/admin/integrations/test-webhook', [$adminController, 'testWebhook']);
$router->add('GET', '/admin/export/orders.csv', [$adminController, 'exportOrdersCsv']);
$router->add('GET', '/admin/export/customers.csv', [$adminController, 'exportCustomersCsv']);

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
