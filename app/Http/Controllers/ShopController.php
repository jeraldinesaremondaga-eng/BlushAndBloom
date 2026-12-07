<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function home(): View
    {
        $all = Product::query()->orderBy('id')->get();
        $bySlug = $all->keyBy('slug');
        $essentials = collect((array) config('shop.essentials'))
            ->map(static fn (string $slug): ?Product => $bySlug->get($slug))
            ->filter()
            ->values();

        $sorted = $this->sorted($all);
        $tiles = [];
        foreach ((array) config('shop.groups') as $group => $label) {
            foreach ($sorted as $product) {
                if (category_group($product->category) === $group) {
                    $tiles[] = [
                        'group' => $group,
                        'label' => $label,
                        'image' => $product->image_url,
                    ];
                    break;
                }
            }
        }

        return view('home', [
            'title' => 'Blush and Bloom | Makeup and skincare, worn all day',
            'products' => $essentials,
            'tiles' => $tiles,
            'total' => $all->count(),
        ]);
    }

    public function index(): View
    {
        return view('shop', [
            'title' => 'Shop | Blush and Bloom',
            'products' => $this->sorted(Product::query()->orderBy('id')->get()),
        ]);
    }

    public function show(string $slug): View|Response
    {
        $product = Product::query()->where('slug', $slug)->first();
        if ($product === null) {
            return response()->view('errors.404', [
                'title' => 'Product not found | Blush and Bloom',
            ], 404);
        }

        $group = category_group($product->category);
        $others = $this->sorted(Product::query()->where('id', '!=', $product->id)->orderBy('id')->get());
        $same = $others->filter(static fn (Product $p): bool => category_group($p->category) === $group);
        $rest = $others->filter(static fn (Product $p): bool => category_group($p->category) !== $group);

        return view('product', [
            'title' => $product->name . ' | Blush and Bloom',
            'product' => $product,
            'related' => $same->concat($rest)->take(3)->values(),
        ]);
    }

    private function sorted(Collection $products): Collection
    {
        $order = array_flip(array_keys((array) config('shop.groups')));

        return $products->sort(static fn (Product $a, Product $b): int => [
            $order[category_group($a->category)] ?? 99,
            $a->id,
        ] <=> [
            $order[category_group($b->category)] ?? 99,
            $b->id,
        ])->values();
    }
}
