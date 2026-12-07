@php
    $path = '/' . ltrim(request()->path(), '/');
    $onShop = str_starts_with($path, '/shop');
    $onTrack = $path === '/track';
    $onContact = $path === '/contact';
    $freeOver = (int) config('shop.free_shipping_over_cents', 0);
    $currencyJson = json_encode($activeCurrency, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES);
    $cartJson = json_encode($cartState, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES);
    $bodyClass = 'page-' . (trim(preg_replace('#[^a-z0-9]+#', '-', $path) ?? '', '-') ?: 'home');
    $flash = session('flash');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description ?? 'Foundation, lipstick, lip liner, blush and highlighter. Five makeup essentials made to be worn all day.' }}">
    <meta name="theme-color" content="#2a0e22">
    <title>{{ $title ?? 'Blush and Bloom' }}</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Ccircle cx='16' cy='16' r='15' fill='%232a0e22'/%3E%3Ccircle cx='16' cy='16' r='6' fill='%23e8808f'/%3E%3C/svg%3E">
    <script>
        try {
            if (sessionStorage.getItem('bloom-nav')) {
                document.documentElement.classList.add('is-entering');
                setTimeout(function () { document.documentElement.classList.remove('is-entering'); }, 2500);
            }
        } catch (e) {}
    </script>
    <link rel="stylesheet" href="{{ shop_asset('main.css') }}">
</head>
<body class="{{ $bodyClass }}">
<a class="skip-link" href="#main">Skip to content</a>
<div class="curtain" aria-hidden="true" data-curtain></div>

@if ($freeOver > 0)
    <div class="announce">Free standard shipping on orders over {{ money($freeOver) }}</div>
@endif

<header class="site-header">
    <div class="container site-header__bar">
        <button class="icon-btn nav-toggle" type="button" data-bs-toggle="offcanvas" data-bs-target="#menu" aria-controls="menu" aria-label="Open menu">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M4 8h16M4 16h16"/></svg>
        </button>

        <a class="brand" href="{{ route('shop.home') }}" aria-label="Blush and Bloom, home">
            @include('partials.bloom-mark', ['class' => 'brand__mark'])
            <span class="brand__name">Blush and Bloom</span>
        </a>

        <nav class="primary-nav" aria-label="Main">
            <a href="{{ route('shop.index') }}"{!! $onShop ? ' aria-current="page"' : '' !!}>Shop</a>
            <a href="{{ route('track.show') }}"{!! $onTrack ? ' aria-current="page"' : '' !!}>Track</a>
            <a href="{{ route('contact.show') }}"{!! $onContact ? ' aria-current="page"' : '' !!}>Contact</a>
        </nav>

        <div class="header-actions">
            <form class="currency-menu" method="post" action="{{ route('currency.update') }}" data-currency-menu>
                @csrf
                <input type="hidden" name="currency" value="{{ $activeCurrency['code'] }}" data-currency-value>
                <button
                    id="header-currency"
                    class="currency-menu__btn"
                    type="button"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-label="Display currency: {{ $activeCurrency['code'] }}"
                    data-currency-trigger
                >
                    <span class="currency-menu__sym" aria-hidden="true">{{ trim($activeCurrency['symbol']) }}</span>
                    <span class="currency-menu__code">{{ $activeCurrency['code'] }}</span>
                    <svg class="currency-menu__chev" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </button>
                <ul class="currency-menu__list" role="listbox" aria-label="Display currency" data-currency-list hidden>
                    @foreach ($allCurrencies as $code => $meta)
                        @php $isCurrent = $activeCurrency['code'] === $code; @endphp
                        <li role="option" aria-selected="{{ $isCurrent ? 'true' : 'false' }}">
                            <button
                                type="button"
                                class="currency-menu__opt{{ $isCurrent ? ' is-selected' : '' }}"
                                data-currency-option="{{ $code }}"
                            >
                                <span class="currency-menu__opt-sym">{{ trim((string) $meta['symbol']) }}</span>
                                <span class="currency-menu__opt-body">
                                    <span class="currency-menu__opt-code">{{ $code }}</span>
                                    <span class="currency-menu__opt-name">{{ (string) ($meta['name'] ?? $code) }}</span>
                                </span>
                                @if ($isCurrent)
                                    <svg class="currency-menu__check" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                                @endif
                            </button>
                        </li>
                    @endforeach
                </ul>
            </form>

            <a class="bag-btn" href="{{ route('checkout.show') }}" data-bag-open aria-label="Open your bag">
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
        <a href="{{ route('shop.home') }}">Home</a>
        <a href="{{ route('shop.index') }}">Shop</a>
        <a href="{{ route('track.show') }}">Track</a>
        <a href="{{ route('contact.show') }}">Contact</a>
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

@if (is_array($flash) && ! empty($flash['message']))
    <div class="flash-region">
        <div class="flash flash--{{ $flash['type'] ?? 'info' }}" role="{{ ($flash['type'] ?? '') === 'danger' ? 'alert' : 'status' }}" data-flash>
            <span>{{ $flash['message'] }}</span>
            <button class="flash__close" type="button" aria-label="Dismiss" data-flash-close>
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </div>
@endif
<div class="flash-region" data-toast-region aria-live="polite"></div>

<main id="main" tabindex="-1">@yield('content')</main>

<footer class="site-footer">
    <div class="container footer__grid">
        <div class="footer__brand">
            <a class="brand" href="{{ route('shop.home') }}">
                @include('partials.bloom-mark', ['class' => 'brand__mark'])
                <span class="brand__name">Blush and Bloom</span>
            </a>
            <p>Five makeup essentials, made to be worn from morning to night.</p>
        </div>
        <nav class="footer__col" aria-label="Shop">
            <h2>Shop</h2>
            @foreach ((array) config('shop.groups') as $slug => $label)
                <a href="{{ route('shop.index', ['g' => $slug]) }}">{{ $label }}</a>
            @endforeach
        </nav>
        <nav class="footer__col" aria-label="Help">
            <h2>Help</h2>
            <a href="{{ route('track.show') }}">Track your order</a>
            <a href="{{ route('contact.show') }}">Contact us</a>
            <a href="{{ route('contact.show') }}#faq">Shipping and payment</a>
        </nav>
        <div class="footer__col">
            <h2>Get in touch</h2>
            <a href="mailto:{{ config('shop.email') }}">{{ config('shop.email') }}</a>
            @if (config('shop.phone'))
                <a href="tel:{{ preg_replace('#\s+#', '', (string) config('shop.phone')) }}">{{ config('shop.phone') }}</a>
            @endif
            <span>{{ config('shop.hours') }}</span>
        </div>
    </div>
    <div class="container footer__legal">
        <span>&copy; {{ date('Y') }} Blush and Bloom</span>
    </div>
</footer>

<button class="to-top" type="button" data-to-top aria-label="Back to top">
    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V6M6 11l6-6 6 6"/></svg>
</button>

<script type="application/json" id="currency-state">{!! $currencyJson !!}</script>
<script type="application/json" id="cart-state">{!! $cartJson !!}</script>
<script src="{{ shop_asset('main.js') }}" defer></script>
</body>
</html>
