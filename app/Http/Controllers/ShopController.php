<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function home(): View
    {
        $all = $this->productsWithMetrics();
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
            'products' => $this->sorted($this->productsWithMetrics()),
        ]);
    }

    public function show(string $slug): View|Response
    {
        $all = $this->productsWithMetrics();
        $product = $all->firstWhere('slug', $slug);
        if ($product === null) {
            return response()->view('errors.404', [
                'title' => 'Product not found | Blush and Bloom',
            ], 404);
        }

        $group = category_group($product->category);
        $others = $this->sorted($all->reject(static fn (Product $p): bool => (int) $p->id === (int) $product->id));
        $same = $others->filter(static fn (Product $p): bool => category_group($p->category) === $group);
        $rest = $others->filter(static fn (Product $p): bool => category_group($p->category) !== $group);

        return view('product', [
            'title' => $product->name . ' | Blush and Bloom',
            'product' => $product,
            'related' => $same->concat($rest)->take(3)->values(),
        ]);
    }

    private function productsWithMetrics(): Collection
    {
        $products = Product::query()
            ->withSum([
                'orderItems as sales_count' => static function ($query): void {
                    $query->whereHas('order', static function ($orderQuery): void {
                        $orderQuery->where('status', '!=', OrderStatus::Cancelled->value);
                    });
                },
            ], 'quantity')
            ->withCount([
                'orderItems as orders_count' => static function ($query): void {
                    $query->whereHas('order', static function ($orderQuery): void {
                        $orderQuery->where('status', '!=', OrderStatus::Cancelled->value);
                    });
                },
            ])
            ->orderBy('id')
            ->get();

        $essentials = array_values((array) config('shop.essentials'));
        $essentialRank = array_flip($essentials);
        $essentialCount = count($essentials);

        foreach ($products as $product) {
            $sales = (int) ($product->sales_count ?? 0);
            $orders = (int) ($product->orders_count ?? 0);
            $essentialBoost = isset($essentialRank[$product->slug])
                ? ($essentialCount - $essentialRank[$product->slug]) * 10
                : 0;

            $product->setAttribute('sales_count', $sales);
            $product->setAttribute('popularity_score', ($orders * 10) + ($sales * 3) + $essentialBoost);
        }

        $trendingIds = $products
            ->filter(static fn (Product $p): bool => (int) $p->popularity_score > 0)
            ->sortByDesc(static fn (Product $p): array => [(int) $p->popularity_score, -(int) $p->id])
            ->take(6)
            ->pluck('id')
            ->all();

        $newIds = $products
            ->sortByDesc('id')
            ->take(8)
            ->pluck('id')
            ->all();

        $trendingSet = array_flip($trendingIds);
        $newSet = array_flip($newIds);

        foreach ($products as $product) {
            $id = (int) $product->id;
            $badge = null;
            if (isset($trendingSet[$id])) {
                $badge = 'trending';
            } elseif (isset($newSet[$id])) {
                $badge = 'new';
            }
            $product->setAttribute('badge', $badge);
        }

        return $products;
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
