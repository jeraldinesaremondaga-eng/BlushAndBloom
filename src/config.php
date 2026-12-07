<?php

declare(strict_types=1);

// Shop settings. Edit the values on the right of the arrows, save, and refresh the page.
return [
    'brand' => 'Blush and Bloom',
    'email' => 'hello@blushandbloom.example',
    'phone' => '',
    'hours' => 'Monday to Friday, 9am to 5pm',
    'reply_time' => 'two working days',
    'default_country' => 'United States',

    'free_shipping_over_cents' => 5000,
    'shipping' => [
        'standard' => ['label' => 'Standard', 'eta' => '3 to 5 working days', 'cents' => 500],
        'express' => ['label' => 'Express', 'eta' => '1 to 2 working days', 'cents' => 1200],
    ],

    'payment' => [
        'delivery' => [
            'label' => 'Pay when it arrives',
            'note' => 'Pay the courier when your order is delivered.',
        ],
        'transfer' => [
            'label' => 'Bank transfer',
            'note' => 'We email our bank details once we confirm your order, and ship when the payment arrives.',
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
