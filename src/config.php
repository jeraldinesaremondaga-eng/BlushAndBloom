<?php

declare(strict_types=1);

// Shop settings. Edit the values on the right of the arrows, save, and refresh the page.
return [
    'brand' => 'Blush and Bloom',
    'email' => 'hello.blushandbloom@gmail.com',
    'phone' => '',
    'hours' => 'Monday to Friday, 9am to 5pm',
    'reply_time' => 'two working days',
    'default_country' => 'Philippines',
    'fallback_currency' => 'PHP',

    // Supported display currencies and fallback exchange rates relative to 1 USD.
    // Live rates refresh automatically when HTTPS is available; these are used as fast fallbacks.
    'currencies' => [
        'PHP' => ['label' => 'PHP (₱)', 'name' => 'Philippine Peso', 'symbol' => '₱', 'rate' => 58.0, 'decimals' => 2],
        'USD' => ['label' => 'USD ($)', 'name' => 'US Dollar', 'symbol' => '$', 'rate' => 1.0, 'decimals' => 2],
        'EUR' => ['label' => 'EUR (€)', 'name' => 'Euro', 'symbol' => '€', 'rate' => 0.92, 'decimals' => 2],
        'GBP' => ['label' => 'GBP (£)', 'name' => 'British Pound', 'symbol' => '£', 'rate' => 0.79, 'decimals' => 2],
        'JPY' => ['label' => 'JPY (¥)', 'name' => 'Japanese Yen', 'symbol' => '¥', 'rate' => 152.0, 'decimals' => 0],
        'SGD' => ['label' => 'SGD (S$)', 'name' => 'Singapore Dollar', 'symbol' => 'S$', 'rate' => 1.34, 'decimals' => 2],
        'AUD' => ['label' => 'AUD (A$)', 'name' => 'Australian Dollar', 'symbol' => 'A$', 'rate' => 1.54, 'decimals' => 2],
        'CAD' => ['label' => 'CAD (C$)', 'name' => 'Canadian Dollar', 'symbol' => 'C$', 'rate' => 1.39, 'decimals' => 2],
        'KRW' => ['label' => 'KRW (₩)', 'name' => 'South Korean Won', 'symbol' => '₩', 'rate' => 1390.0, 'decimals' => 0],
        'MYR' => ['label' => 'MYR (RM)', 'name' => 'Malaysian Ringgit', 'symbol' => 'RM', 'rate' => 4.45, 'decimals' => 2],
        'IDR' => ['label' => 'IDR (Rp)', 'name' => 'Indonesian Rupiah', 'symbol' => 'Rp', 'rate' => 15800.0, 'decimals' => 0],
        'THB' => ['label' => 'THB (฿)', 'name' => 'Thai Baht', 'symbol' => '฿', 'rate' => 34.5, 'decimals' => 2],
        'VND' => ['label' => 'VND (₫)', 'name' => 'Vietnamese Dong', 'symbol' => '₫', 'rate' => 25300.0, 'decimals' => 0],
        'INR' => ['label' => 'INR (₹)', 'name' => 'Indian Rupee', 'symbol' => '₹', 'rate' => 84.5, 'decimals' => 2],
        'HKD' => ['label' => 'HKD (HK$)', 'name' => 'Hong Kong Dollar', 'symbol' => 'HK$', 'rate' => 7.78, 'decimals' => 2],
        'TWD' => ['label' => 'TWD (NT$)', 'name' => 'New Taiwan Dollar', 'symbol' => 'NT$', 'rate' => 32.5, 'decimals' => 0],
        'CNY' => ['label' => 'CNY (¥)', 'name' => 'Chinese Yuan', 'symbol' => '¥', 'rate' => 7.25, 'decimals' => 2],
        'NZD' => ['label' => 'NZD (NZ$)', 'name' => 'New Zealand Dollar', 'symbol' => 'NZ$', 'rate' => 1.68, 'decimals' => 2],
        'AED' => ['label' => 'AED', 'name' => 'UAE Dirham', 'symbol' => 'AED ', 'rate' => 3.67, 'decimals' => 2],
        'CHF' => ['label' => 'CHF', 'name' => 'Swiss Franc', 'symbol' => 'CHF ', 'rate' => 0.88, 'decimals' => 2],
    ],

    'free_shipping_over_cents' => 5000,
    'shipping' => [
        'standard' => ['label' => 'Standard', 'eta' => '3 to 5 working days', 'cents' => 500],
        'express' => ['label' => 'Express', 'eta' => '1 to 2 working days', 'cents' => 1200],
    ],

    'payment' => [
        'gcash' => [
            'label' => 'GCash',
            'note' => 'Pay quickly using your GCash wallet.',
            'icon' => '/images/payment/gcash.svg',
        ],
        'maya' => [
            'label' => 'Maya',
            'note' => 'Pay fast and securely with your Maya wallet.',
            'icon' => '/images/payment/maya.svg',
            'dark_logo' => true,
        ],
        'paypal' => [
            'label' => 'PayPal',
            'note' => 'Check out safely with your PayPal account.',
            'icon' => '/images/payment/paypal.svg',
        ],
        'gpay' => [
            'label' => 'Google Pay',
            'note' => 'Fast, secure checkout with Google Pay.',
            'icon' => '/images/payment/gpay.svg',
        ],
        'apple_pay' => [
            'label' => 'Apple Pay',
            'note' => 'Pay seamlessly with Apple Pay.',
            'icon' => '/images/payment/apple-pay.svg',
        ],
        'card' => [
            'label' => 'Card',
            'note' => 'Pay with Visa, Mastercard, or any major credit or debit card.',
            'icon' => '/images/payment/card.svg',
        ],
        'cod' => [
            'label' => 'Cash on Delivery',
            'note' => 'Pay the courier in cash when your order is delivered.',
            'icon' => '/images/payment/cod.svg',
        ],
    ],

    // The five products shown in the home page hero and "put it on in this order" section.
    'essentials' => ['silk-veil-foundation', 'velvet-petal-lipstick', 'contour-line-lip-liner', 'cheek-bloom-blush', 'dew-lighter'],

    // Shop sections, in the order they appear.
    'groups' => [
        'face' => 'Face',
        'cheeks' => 'Cheeks',
        'eyes' => 'Eyes',
        'lips' => 'Lips',
        'skin' => 'Skin',
        'tools' => 'Tools',
        'nails' => 'Nails',
        'fragrance' => 'Fragrance',
    ],

    // Every product type, and the shop section it belongs to.
    'categories' => [
        'foundation' => ['label' => 'Foundation', 'group' => 'face'],
        'concealer' => ['label' => 'Concealer', 'group' => 'face'],
        'powder' => ['label' => 'Powder', 'group' => 'face'],
        'spray' => ['label' => 'Setting spray', 'group' => 'face'],
        'blush' => ['label' => 'Blush', 'group' => 'cheeks'],
        'lighter' => ['label' => 'Highlighter', 'group' => 'cheeks'],
        'bronzer' => ['label' => 'Bronzer', 'group' => 'cheeks'],
        'eyeshadow' => ['label' => 'Eyeshadow', 'group' => 'eyes'],
        'mascara' => ['label' => 'Mascara', 'group' => 'eyes'],
        'eyeliner' => ['label' => 'Eyeliner', 'group' => 'eyes'],
        'brows' => ['label' => 'Brows', 'group' => 'eyes'],
        'lipstick' => ['label' => 'Lipstick', 'group' => 'lips'],
        'lipliner' => ['label' => 'Lip liner', 'group' => 'lips'],
        'gloss' => ['label' => 'Lip gloss', 'group' => 'lips'],
        'lipbalm' => ['label' => 'Lip balm', 'group' => 'lips'],
        'serum' => ['label' => 'Serum', 'group' => 'skin'],
        'moisturizer' => ['label' => 'Moisturizer', 'group' => 'skin'],
        'skinset' => ['label' => 'Skin sets', 'group' => 'skin'],
        'brushes' => ['label' => 'Brushes', 'group' => 'tools'],
        'bags' => ['label' => 'Bags', 'group' => 'tools'],
        'nails' => ['label' => 'Nail polish', 'group' => 'nails'],
        'perfume' => ['label' => 'Perfume', 'group' => 'fragrance'],
    ],
];
