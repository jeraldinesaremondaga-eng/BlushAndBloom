<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['slug' => 'silk-veil-foundation', 'name' => 'Silk Veil Foundation', 'category' => 'foundation', 'description' => 'Medium coverage with a soft-focus finish that moves with your skin.', 'price_cents' => 2800, 'image_url' => '/images/products/silk-veil-foundation.jpg'],
            ['slug' => 'velvet-petal-lipstick', 'name' => 'Velvet Petal Lipstick', 'category' => 'lipstick', 'description' => 'A creamy, buildable color that stays comfortable from morning to night.', 'price_cents' => 1900, 'image_url' => '/images/products/velvet-petal-lipstick.jpg'],
            ['slug' => 'contour-line-lip-liner', 'name' => 'Contour Line Lip Liner', 'category' => 'lipliner', 'description' => 'A smooth, long-wearing pencil that defines the lip and stops feathering.', 'price_cents' => 1400, 'image_url' => '/images/products/contour-line-lip-liner.jpg'],
            ['slug' => 'cheek-bloom-blush', 'name' => 'Cheek Bloom Blush', 'category' => 'blush', 'description' => 'A silky powder that blends into a natural flush in a single sweep.', 'price_cents' => 2200, 'image_url' => '/images/products/cheek-bloom-blush.jpg'],
            ['slug' => 'dew-lighter', 'name' => 'Dew Lighter', 'category' => 'lighter', 'description' => 'A fine-pearl highlighter that catches light on cheekbones and brow bones.', 'price_cents' => 2400, 'image_url' => '/images/products/dew-lighter.jpg'],
            ['slug' => 'sheer-dew-skin-tint', 'name' => 'Sheer Dew Skin Tint', 'category' => 'foundation', 'description' => 'Light, glowy coverage for the days you want your skin to show through.', 'price_cents' => 2400, 'image_url' => '/images/products/sheer-dew-skin-tint.jpg'],
            ['slug' => 'second-skin-concealer', 'name' => 'Second Skin Concealer', 'category' => 'concealer', 'description' => 'Full coverage that blends in seconds and stays put without creasing.', 'price_cents' => 1800, 'image_url' => '/images/products/second-skin-concealer.jpg'],
            ['slug' => 'petal-dust-setting-powder', 'name' => 'Petal Dust Setting Powder', 'category' => 'powder', 'description' => 'A fine, weightless powder that sets your base and softens shine.', 'price_cents' => 2600, 'image_url' => '/images/products/petal-dust-setting-powder.jpg'],
            ['slug' => 'blossom-trio-powder', 'name' => 'Blossom Trio Powder', 'category' => 'powder', 'description' => 'Three coordinated powder shades to set, warm and brighten in one compact.', 'price_cents' => 3000, 'image_url' => '/images/products/blossom-trio-powder.jpg'],
            ['slug' => 'held-in-place-setting-spray', 'name' => 'Held in Place Setting Spray', 'category' => 'spray', 'description' => 'A fine mist that locks your makeup in from morning to night.', 'price_cents' => 2000, 'image_url' => '/images/products/held-in-place-setting-spray.jpg'],
            ['slug' => 'rose-water-face-mist', 'name' => 'Rose Water Face Mist', 'category' => 'spray', 'description' => 'A cooling mist to refresh your skin and your makeup through the day.', 'price_cents' => 1800, 'image_url' => '/images/products/rose-water-face-mist.jpg'],
            ['slug' => 'garden-rose-blush-duo', 'name' => 'Garden Rose Blush Duo', 'category' => 'blush', 'description' => 'Two buildable pinks in one pan, for a flush that goes from soft to bold.', 'price_cents' => 2600, 'image_url' => '/images/products/garden-rose-blush-duo.jpg'],
            ['slug' => 'gilded-glow-compact', 'name' => 'Gilded Glow Compact', 'category' => 'lighter', 'description' => 'A golden pressed highlighter in a mirrored compact you can toss in any bag.', 'price_cents' => 2800, 'image_url' => '/images/products/gilded-glow-compact.jpg'],
            ['slug' => 'golden-hour-bronzer', 'name' => 'Golden Hour Bronzer', 'category' => 'bronzer', 'description' => 'A warm, silky bronzer that adds depth without turning orange.', 'price_cents' => 2600, 'image_url' => '/images/products/golden-hour-bronzer.jpg'],
            ['slug' => 'dusk-garden-palette', 'name' => 'Dusk Garden Palette', 'category' => 'eyeshadow', 'description' => 'Soft mauves, plums and neutrals in matte and shimmer finishes.', 'price_cents' => 3800, 'image_url' => '/images/products/dusk-garden-palette.jpg'],
            ['slug' => 'soft-neutrals-palette', 'name' => 'Soft Neutrals Palette', 'category' => 'eyeshadow', 'description' => 'Everyday browns and creams that blend easily from lid to crease.', 'price_cents' => 3600, 'image_url' => '/images/products/soft-neutrals-palette.jpg'],
            ['slug' => 'berry-haze-palette', 'name' => 'Berry Haze Palette', 'category' => 'eyeshadow', 'description' => 'Berry, rose and wine shades for eyes that look good in any light.', 'price_cents' => 3800, 'image_url' => '/images/products/berry-haze-palette.jpg'],
            ['slug' => 'matte-nudes-palette', 'name' => 'Matte Nudes Palette', 'category' => 'eyeshadow', 'description' => 'A velvety matte set built for easy, no-fuss eye looks.', 'price_cents' => 3400, 'image_url' => '/images/products/matte-nudes-palette.jpg'],
            ['slug' => 'twilight-mini-palette', 'name' => 'Twilight Mini Palette', 'category' => 'eyeshadow', 'description' => 'Cool-toned shades in a compact size made for travel.', 'price_cents' => 2400, 'image_url' => '/images/products/twilight-mini-palette.jpg'],
            ['slug' => 'lash-bloom-mascara', 'name' => 'Lash Bloom Mascara', 'category' => 'mascara', 'description' => 'Lifts, lengthens and separates lashes without clumping.', 'price_cents' => 1900, 'image_url' => '/images/products/lash-bloom-mascara.jpg'],
            ['slug' => 'full-fan-mascara', 'name' => 'Full Fan Mascara', 'category' => 'mascara', 'description' => 'A volumizing formula with a curved wand that reaches every lash.', 'price_cents' => 1800, 'image_url' => '/images/products/full-fan-mascara.jpg'],
            ['slug' => 'smoke-line-kohl-pencil', 'name' => 'Smoke Line Kohl Pencil', 'category' => 'eyeliner', 'description' => 'A soft, smudgeable pencil for a quick smoky line.', 'price_cents' => 1300, 'image_url' => '/images/products/smoke-line-kohl-pencil.jpg'],
            ['slug' => 'ink-edge-pencil-liner', 'name' => 'Ink Edge Pencil Liner', 'category' => 'eyeliner', 'description' => 'A precise, long-wearing liner that stays sharp from day to night.', 'price_cents' => 1400, 'image_url' => '/images/products/ink-edge-pencil-liner.jpg'],
            ['slug' => 'brow-sculpt-pencil', 'name' => 'Brow Sculpt Pencil', 'category' => 'brows', 'description' => 'A fine tip that draws natural, hair-like strokes and fills gaps.', 'price_cents' => 1400, 'image_url' => '/images/products/brow-sculpt-pencil.jpg'],
            ['slug' => 'brow-define-duo', 'name' => 'Brow Define Duo', 'category' => 'brows', 'description' => 'A pencil and spoolie in one, for shaping and filling in a single step.', 'price_cents' => 1600, 'image_url' => '/images/products/brow-define-duo.jpg'],
            ['slug' => 'rouge-garden-lipstick', 'name' => 'Rouge Garden Lipstick', 'category' => 'lipstick', 'description' => 'A true red with a satin finish and comfortable, all-day wear.', 'price_cents' => 2000, 'image_url' => '/images/products/rouge-garden-lipstick.jpg'],
            ['slug' => 'nude-petal-lipstick', 'name' => 'Nude Petal Lipstick', 'category' => 'lipstick', 'description' => 'A soft, wearable pink-beige that suits almost everything.', 'price_cents' => 1900, 'image_url' => '/images/products/nude-petal-lipstick.jpg'],
            ['slug' => 'berry-kiss-lipstick', 'name' => 'Berry Kiss Lipstick', 'category' => 'lipstick', 'description' => 'A cool berry pink in a smooth, buildable formula.', 'price_cents' => 1900, 'image_url' => '/images/products/berry-kiss-lipstick.jpg'],
            ['slug' => 'black-cherry-lipstick', 'name' => 'Black Cherry Lipstick', 'category' => 'lipstick', 'description' => 'A deep, dark cherry that looks rich in a single swipe.', 'price_cents' => 2000, 'image_url' => '/images/products/black-cherry-lipstick.jpg'],
            ['slug' => 'classic-red-bullet', 'name' => 'Classic Red Bullet', 'category' => 'lipstick', 'description' => 'The red you reach for when you want to be noticed.', 'price_cents' => 2200, 'image_url' => '/images/products/classic-red-bullet.jpg'],
            ['slug' => 'rose-dust-lipstick', 'name' => 'Rose Dust Lipstick', 'category' => 'lipstick', 'description' => 'A muted rose with a soft, creamy finish.', 'price_cents' => 1900, 'image_url' => '/images/products/rose-dust-lipstick.jpg'],
            ['slug' => 'glass-petal-lip-gloss', 'name' => 'Glass Petal Lip Gloss', 'category' => 'gloss', 'description' => 'A high-shine gloss that feels light and never sticky.', 'price_cents' => 1600, 'image_url' => '/images/products/glass-petal-lip-gloss.jpg'],
            ['slug' => 'honey-dew-lip-oil', 'name' => 'Honey Dew Lip Oil', 'category' => 'gloss', 'description' => 'A nourishing, glossy oil that leaves lips soft and smooth.', 'price_cents' => 1800, 'image_url' => '/images/products/honey-dew-lip-oil.jpg'],
            ['slug' => 'morning-dew-lip-balm', 'name' => 'Morning Dew Lip Balm', 'category' => 'lipbalm', 'description' => 'A small tin of comfort for dry lips, with a light, glossy finish.', 'price_cents' => 1200, 'image_url' => '/images/products/morning-dew-lip-balm.jpg'],
            ['slug' => 'rose-tin-lip-balm', 'name' => 'Rose Tin Lip Balm', 'category' => 'lipbalm', 'description' => 'A softly tinted balm that keeps lips smooth all day.', 'price_cents' => 1100, 'image_url' => '/images/products/rose-tin-lip-balm.jpg'],
            ['slug' => 'petal-dew-serum', 'name' => 'Petal Dew Serum', 'category' => 'serum', 'description' => 'A light, fast-absorbing serum for a fresh, hydrated look under makeup.', 'price_cents' => 3400, 'image_url' => '/images/products/petal-dew-serum.jpg'],
            ['slug' => 'rosewater-essence', 'name' => 'Rosewater Essence', 'category' => 'serum', 'description' => 'A silky essence to pat in after cleansing for soft, plump-looking skin.', 'price_cents' => 2800, 'image_url' => '/images/products/rosewater-essence.jpg'],
            ['slug' => 'night-bloom-oil', 'name' => 'Night Bloom Oil', 'category' => 'serum', 'description' => 'A nourishing facial oil to press in before bed.', 'price_cents' => 3600, 'image_url' => '/images/products/night-bloom-oil.jpg'],
            ['slug' => 'mini-serum-set', 'name' => 'Mini Serum Set', 'category' => 'serum', 'description' => 'Four small serums to try, in sizes made for travel.', 'price_cents' => 4200, 'image_url' => '/images/products/mini-serum-set.jpg'],
            ['slug' => 'cloud-cream-moisturizer', 'name' => 'Cloud Cream Moisturizer', 'category' => 'moisturizer', 'description' => 'A soft, whipped cream that leaves skin comfortable all day.', 'price_cents' => 3000, 'image_url' => '/images/products/cloud-cream-moisturizer.jpg'],
            ['slug' => 'rose-garden-night-cream', 'name' => 'Rose Garden Night Cream', 'category' => 'moisturizer', 'description' => 'A rich cream for the end of the day, lightly scented with rose.', 'price_cents' => 3800, 'image_url' => '/images/products/rose-garden-night-cream.jpg'],
            ['slug' => 'barrier-balm', 'name' => 'Barrier Balm', 'category' => 'moisturizer', 'description' => 'A thick, protective balm for dry patches and weather-worn skin.', 'price_cents' => 2400, 'image_url' => '/images/products/barrier-balm.jpg'],
            ['slug' => 'glow-ritual-set', 'name' => 'Glow Ritual Set', 'category' => 'skinset', 'description' => 'A cream, a serum and a sheet mask packed together for a weekly reset.', 'price_cents' => 4800, 'image_url' => '/images/products/glow-ritual-set.jpg'],
            ['slug' => 'jade-roller-kit', 'name' => 'Jade Roller Kit', 'category' => 'skinset', 'description' => 'A roller, towel and mask set for a calm, five-minute routine.', 'price_cents' => 3400, 'image_url' => '/images/products/jade-roller-kit.jpg'],
            ['slug' => 'blending-brush-trio', 'name' => 'Blending Brush Trio', 'category' => 'brushes', 'description' => 'Three soft brushes for powder, blush and blending.', 'price_cents' => 3200, 'image_url' => '/images/products/blending-brush-trio.jpg'],
            ['slug' => 'everyday-brush-set', 'name' => 'Everyday Brush Set', 'category' => 'brushes', 'description' => 'The brushes you need for face and eyes, in one set.', 'price_cents' => 4000, 'image_url' => '/images/products/everyday-brush-set.jpg'],
            ['slug' => 'studio-brush-collection', 'name' => 'Studio Brush Collection', 'category' => 'brushes', 'description' => 'A full set of soft, dense brushes for a flawless finish.', 'price_cents' => 5200, 'image_url' => '/images/products/studio-brush-collection.jpg'],
            ['slug' => 'powder-brush', 'name' => 'Powder Brush', 'category' => 'brushes', 'description' => 'A big, fluffy brush that sweeps powder on evenly.', 'price_cents' => 1800, 'image_url' => '/images/products/powder-brush.jpg'],
            ['slug' => 'blush-zip-pouch', 'name' => 'Blush Zip Pouch', 'category' => 'bags', 'description' => 'A slim pink pouch that holds your daily essentials.', 'price_cents' => 1800, 'image_url' => '/images/products/blush-zip-pouch.jpg'],
            ['slug' => 'everyday-makeup-pouch', 'name' => 'Everyday Makeup Pouch', 'category' => 'bags', 'description' => 'A roomy zip pouch for makeup, brushes and more.', 'price_cents' => 2200, 'image_url' => '/images/products/everyday-makeup-pouch.jpg'],
            ['slug' => 'travel-brush-roll', 'name' => 'Travel Brush Roll', 'category' => 'bags', 'description' => 'A roll that keeps your brushes clean and safe on the go.', 'price_cents' => 4400, 'image_url' => '/images/products/travel-brush-roll.jpg'],
            ['slug' => 'garden-party-nail-set', 'name' => 'Garden Party Nail Set', 'category' => 'nails', 'description' => 'Five polishes in colors made to go together.', 'price_cents' => 2800, 'image_url' => '/images/products/garden-party-nail-set.jpg'],
            ['slug' => 'pastel-nail-collection', 'name' => 'Pastel Nail Collection', 'category' => 'nails', 'description' => 'Six soft pastel shades that glide on evenly.', 'price_cents' => 3200, 'image_url' => '/images/products/pastel-nail-collection.jpg'],
            ['slug' => 'rose-noir-nail-duo', 'name' => 'Rose Noir Nail Duo', 'category' => 'nails', 'description' => 'A pink and a black polish for mix-and-match manicures.', 'price_cents' => 1800, 'image_url' => '/images/products/rose-noir-nail-duo.jpg'],
            ['slug' => 'cherry-gloss-nail-polish', 'name' => 'Cherry Gloss Nail Polish', 'category' => 'nails', 'description' => 'A single high-shine polish in a rich cherry.', 'price_cents' => 1000, 'image_url' => '/images/products/cherry-gloss-nail-polish.jpg'],
            ['slug' => 'bloom-eau-de-parfum', 'name' => 'Bloom Eau de Parfum', 'category' => 'perfume', 'description' => 'Fresh florals with a soft, powdery finish.', 'price_cents' => 6800, 'image_url' => '/images/products/bloom-eau-de-parfum.jpg'],
            ['slug' => 'white-petal-eau-de-parfum', 'name' => 'White Petal Eau de Parfum', 'category' => 'perfume', 'description' => 'A clean, airy scent with white flowers at its heart.', 'price_cents' => 6400, 'image_url' => '/images/products/white-petal-eau-de-parfum.jpg'],
            ['slug' => 'golden-hour-parfum', 'name' => 'Golden Hour Parfum', 'category' => 'perfume', 'description' => 'A warm, glowing scent for evenings.', 'price_cents' => 7200, 'image_url' => '/images/products/golden-hour-parfum.jpg'],
            ['slug' => 'clear-glass-eau-de-toilette', 'name' => 'Clear Glass Eau de Toilette', 'category' => 'perfume', 'description' => 'A light, fresh everyday scent.', 'price_cents' => 5400, 'image_url' => '/images/products/clear-glass-eau-de-toilette.jpg'],
            ['slug' => 'morning-mist-cologne', 'name' => 'Morning Mist Cologne', 'category' => 'perfume', 'description' => 'A cool, clean cologne to wake you up.', 'price_cents' => 4800, 'image_url' => '/images/products/morning-mist-cologne.jpg'],
        ];

        Product::query()->upsert(
            $products,
            ['slug'],
            ['name', 'category', 'description', 'price_cents', 'image_url'],
        );
    }
}
