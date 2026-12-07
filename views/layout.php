<?php
$path = rtrim((string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';
$onShop = str_starts_with($path, '/shop');
$onTrack = $path === '/track';
$onContact = $path === '/contact';
$freeOver = (int) config('free_shipping_over_cents', 0);
$activeCurrency = App\Currency::current();
$allCurrencies = (array) config('currencies', []);
$currencyJson = json_encode($activeCurrency, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES);
$cartJson = json_encode($this->cartState(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES);
$bodyClass = 'page-' . (trim(preg_replace('#[^a-z0-9]+#', '-', $path) ?? '', '-') ?: 'home');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e($this->csrfToken()) ?>">
    <meta name="description" content="<?= e($description ?? 'Foundation, lipstick, lip liner, blush and highlighter. Five makeup essentials made to be worn all day.') ?>">
    <meta name="theme-color" content="#2a0e22">
    <title><?= e($title) ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Ccircle cx='16' cy='16' r='15' fill='%232a0e22'/%3E%3Ccircle cx='16' cy='16' r='6' fill='%23e8808f'/%3E%3C/svg%3E">
    <script>
        // If the visitor just clicked a link inside the shop, the page starts covered by the curtain and slides it away.
        try {
            if (sessionStorage.getItem('bloom-nav')) {
                document.documentElement.classList.add('is-entering');
                setTimeout(function () { document.documentElement.classList.remove('is-entering'); }, 2500);
            }
        } catch (e) {}
    </script>
    <link rel="stylesheet" href="<?= e(asset('main.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main">Skip to content</a>
<div class="curtain" aria-hidden="true" data-curtain></div>

<?php if ($freeOver > 0): ?>
    <div class="announce">Free standard shipping on orders over <?= e(money($freeOver)) ?></div>
<?php endif; ?>

<header class="site-header">
    <div class="container site-header__bar">
        <button class="icon-btn nav-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#menu" aria-controls="menu" aria-label="Open menu">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M4 8h16M4 16h16"/></svg>
        </button>

        <a class="brand" href="/" aria-label="Blush and Bloom, home">
            <?php $this->partial('bloom-mark', ['class' => 'brand__mark']) ?>
            <span class="brand__name">Blush and Bloom</span>
        </a>

        <nav class="primary-nav" aria-label="Main">
            <a href="/shop"<?= $onShop ? ' aria-current="page"' : '' ?>>Shop</a>
            <a href="/track"<?= $onTrack ? ' aria-current="page"' : '' ?>>Track</a>
            <a href="/contact"<?= $onContact ? ' aria-current="page"' : '' ?>>Contact</a>
        </nav>

        <div class="header-actions">
            <form class="currency-menu" method="post" action="/currency" data-currency-menu>
                <?= $this->csrfField() ?>
                <input type="hidden" name="currency" value="<?= e($activeCurrency['code']) ?>" data-currency-value>
                <button
                    id="header-currency"
                    class="currency-menu__btn"
                    type="button"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-label="Display currency: <?= e($activeCurrency['code']) ?>"
                    data-currency-trigger
                >
                    <span class="currency-menu__sym" aria-hidden="true"><?= e(trim($activeCurrency['symbol'])) ?></span>
                    <span class="currency-menu__code"><?= e($activeCurrency['code']) ?></span>
                    <svg class="currency-menu__chev" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </button>
                <ul class="currency-menu__list" role="listbox" aria-label="Display currency" data-currency-list hidden>
                    <?php foreach ($allCurrencies as $code => $meta): ?>
                        <?php $isCurrent = $activeCurrency['code'] === $code; ?>
                        <li role="option" aria-selected="<?= $isCurrent ? 'true' : 'false' ?>">
                            <button
                                type="button"
                                class="currency-menu__opt<?= $isCurrent ? ' is-selected' : '' ?>"
                                data-currency-option="<?= e($code) ?>"
                            >
                                <span class="currency-menu__opt-sym"><?= e(trim((string) $meta['symbol'])) ?></span>
                                <span class="currency-menu__opt-body">
                                    <span class="currency-menu__opt-code"><?= e($code) ?></span>
                                    <span class="currency-menu__opt-name"><?= e((string) ($meta['name'] ?? $code)) ?></span>
                                </span>
                                <?php if ($isCurrent): ?>
                                    <svg class="currency-menu__check" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                                <?php endif; ?>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </form>

            <a class="bag-btn" href="/checkout" data-bag-open aria-label="Open your bag">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8h14l-1 12H6L5 8Z"/><path d="M9 8V7a3 3 0 0 1 6 0v1"/></svg>
                <span class="bag-btn__count" data-bag-count aria-hidden="true">0</span>
            </a>
        </div>
    </div>
</header>

<div class="offcanvas offcanvas-start menu" tabindex="-1" id="menu" aria-label="Menu">
    <div class="offcanvas-header">
        <span class="brand__name">Blush and Bloom</span>
        <button class="icon-btn" type="button" data-bs-dismiss="offcanvas" aria-label="Close menu">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>
    <nav class="offcanvas-body menu__links" aria-label="Menu">
        <a href="/">Home</a>
        <a href="/shop">Shop</a>
        <a href="/track">Track</a>
        <a href="/contact">Contact</a>
    </nav>
</div>

<aside class="offcanvas offcanvas-end bag" tabindex="-1" id="bag" aria-labelledby="bagTitle">
    <div class="offcanvas-header">
        <h2 class="bag__title" id="bagTitle">Your bag</h2>
        <button class="icon-btn" type="button" data-bs-dismiss="offcanvas" aria-label="Close bag">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>
    <div class="bag__ship" data-bag-ship></div>
    <div class="offcanvas-body bag__lines" data-bag-lines></div>
    <div class="bag__foot" data-bag-foot></div>
</aside>

<?php if ($flash = $this->flash()): ?>
    <div class="flash-region">
        <div class="flash flash--<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'danger' ? 'alert' : 'status' ?>" data-flash>
            <span><?= e($flash['message']) ?></span>
            <button class="flash__close" type="button" aria-label="Dismiss" data-flash-close>
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </div>
<?php endif; ?>
<div class="flash-region" data-toast-region aria-live="polite"></div>

<main id="main" tabindex="-1"><?= $content ?></main>

<footer class="site-footer">
    <div class="container footer__grid">
        <div class="footer__brand">
            <a class="brand" href="/">
                <?php $this->partial('bloom-mark', ['class' => 'brand__mark']) ?>
                <span class="brand__name">Blush and Bloom</span>
            </a>
            <p>Five makeup essentials, made to be worn from morning to night.</p>
        </div>
        <nav class="footer__col" aria-label="Shop">
            <h2>Shop</h2>
            <?php foreach ((array) config('groups') as $slug => $label): ?>
                <a href="/shop?g=<?= e($slug) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <nav class="footer__col" aria-label="Help">
            <h2>Help</h2>
            <a href="/track">Track your order</a>
            <a href="/contact">Contact us</a>
            <a href="/contact#faq">Shipping and payment</a>
        </nav>
        <div class="footer__col">
            <h2>Get in touch</h2>
            <a href="mailto:<?= e(config('email')) ?>"><?= e(config('email')) ?></a>
            <?php if (config('phone')): ?><a href="tel:<?= e(preg_replace('#\s+#', '', (string) config('phone'))) ?>"><?= e(config('phone')) ?></a><?php endif; ?>
            <span><?= e(config('hours')) ?></span>
        </div>
    </div>
    <div class="container footer__legal">
        <span>&copy; <?= date('Y') ?> Blush and Bloom</span>
    </div>
</footer>

<button class="to-top" type="button" data-to-top aria-label="Back to top">
    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V6M6 11l6-6 6 6"/></svg>
</button>

<script type="application/json" id="currency-state"><?= $currencyJson ?></script>
<script type="application/json" id="cart-state"><?= $cartJson ?></script>
<script src="<?= e(asset('main.js')) ?>" defer></script>
</body>
</html>
