<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ProductRepository;
use App\View;

final class ShopController
{
    public function __construct(private View $view, private ProductRepository $products)
    {
    }

    public function home(): void
    {
        $all = $this->products->all();
        $bySlug = array_column($all, null, 'slug');
        $essentials = array_values(array_filter(array_map(
            static fn (string $slug): ?array => $bySlug[$slug] ?? null,
            (array) config('essentials'),
        )));

        $tiles = [];
        foreach ((array) config('groups') as $group => $label) {
            foreach ($this->sorted($all) as $product) {
                if (category_group($product['category']) === $group) {
                    $tiles[] = ['group' => $group, 'label' => $label, 'image' => $product['image_url']];
                    break;
                }
            }
        }

        $this->view->render('home', [
            'title' => 'Blush and Bloom | Makeup and skincare, worn all day',
            'products' => $essentials,
            'tiles' => $tiles,
            'total' => count($all),
        ]);
    }

    public function index(): void
    {
        $this->view->render('shop', [
            'title' => 'Shop | Blush and Bloom',
            'products' => $this->sorted($this->products->all()),
        ]);
    }

    public function show(string $slug): void
    {
        $product = $this->products->findBySlug($slug);
        if ($product === null) {
            http_response_code(404);
            $this->view->render('not-found', ['title' => 'Product not found | Blush and Bloom']);
            return;
        }

        $group = category_group($product['category']);
        $others = array_filter($this->sorted($this->products->all()), static fn (array $p): bool => $p['id'] !== $product['id']);
        $same = array_filter($others, static fn (array $p): bool => category_group($p['category']) === $group);
        $rest = array_filter($others, static fn (array $p): bool => category_group($p['category']) !== $group);

        $this->view->render('product', [
            'title' => $product['name'] . ' | Blush and Bloom',
            'product' => $product,
            'related' => array_slice([...$same, ...$rest], 0, 3),
        ]);
    }

    /** Products grouped by shop section, in the order set in config.php. */
    private function sorted(array $products): array
    {
        $order = array_flip(array_keys((array) config('groups')));
        usort($products, static function (array $a, array $b) use ($order): int {
            return [$order[category_group($a['category'])] ?? 99, $a['id']] <=> [$order[category_group($b['category'])] ?? 99, $b['id']];
        });
        return $products;
    }
}
