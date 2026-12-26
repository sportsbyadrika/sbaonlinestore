<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\View;
use App\Services\Catalog;

final class ShopController
{
    public function home(): void
    {
        View::show('shop/home', [
            'featured' => Catalog::cards('p.is_featured = 1', [], 'p.id DESC', 12),
            'latest' => Catalog::cards('1 = 1', [], 'p.id DESC', 12),
            'categories' => Database::all(
                'SELECT c.name, c.slug,
                    (SELECT i.path FROM products p JOIN categories pc ON pc.id = p.category_id JOIN product_images i ON i.product_id = p.id
                     WHERE p.is_active = 1 AND (pc.id = c.id OR pc.parent_id = c.id) ORDER BY p.is_featured DESC, p.id DESC, i.sort_order LIMIT 1) AS image
                 FROM categories c WHERE c.is_active = 1 AND c.parent_id IS NULL ORDER BY c.sort_order, c.name LIMIT 8'
            ),
        ]);
    }

    public function products(): void
    {
        // The search box's department menu sends a category slug along with the words.
        $slug = input('category');
        $category = $slug !== '' ? Catalog::categoryBySlug($slug) : null;
        $this->listing($category);
    }

    public function category(string $slug): void
    {
        $this->listing(Catalog::categoryBySlug($slug) ?? throw new HttpException(404));
    }

    private function listing(?array $category): void
    {
        $attrs = [];
        foreach (is_array($_GET['attr'] ?? null) ? $_GET['attr'] : [] as $name => $values) {
            $values = is_array($values) ? array_slice(array_filter($values, 'is_string'), 0, 20) : [];
            if ($values && count($attrs) < 10) {
                $attrs[(string) $name] = array_values($values);
            }
        }
        $filters = [
            'q' => mb_substr(input('q'), 0, 100),
            'category' => $category === null ? null : (int) $category['id'],
            'brands' => array_slice(input_list('brand'), 0, 30),
            'sizes' => array_slice(input_list('size'), 0, 30),
            'colours' => array_slice(input_list('colour'), 0, 30),
            'attrs' => $attrs,
            'min' => parse_money(input('min')),
            'max' => parse_money(input('max')),
            'in_stock' => input('stock') === '1',
            'sort' => isset(Catalog::SORTS[input('sort')]) ? input('sort') : 'featured',
            'page' => input_int('page', 1),
        ];
        $parentId = $category['parent_id'] ?? $category['id'] ?? null;
        View::show('shop/listing', [
            'category' => $category,
            'filters' => $filters,
            'result' => Catalog::search($filters),
            'siblings' => $parentId ? Catalog::children((int) $parentId) : [],
            'title' => $filters['q'] !== '' ? 'Results for "' . $filters['q'] . '"' : ($category['name'] ?? setting('label_all')),
        ]);
    }

    public function product(string $slug): void
    {
        $product = Catalog::product($slug) ?? throw new HttpException(404);
        View::show('shop/product', [
            'product' => $product,
            'related' => Catalog::cards('p.category_id = ? AND p.id <> ?', [$product['category_id'], $product['id']], 'p.is_featured DESC, p.id DESC', 6),
            'title' => $product['name'],
            'metaDescription' => $product['summary'],
        ]);
    }

    public function suggest(): void
    {
        $q = mb_substr(input('q'), 0, 60);
        $rows = mb_strlen($q) < 2 ? [] : Catalog::cards('(p.name LIKE ? OR p.brand LIKE ?)', [Database::like($q), Database::like($q)], 'p.is_featured DESC, p.name', 8);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array_map(static fn (array $r): array => ['name' => $r['name'], 'url' => url('/product/' . $r['slug'])], $rows), JSON_THROW_ON_ERROR);
    }

    public function page(string $slug): void
    {
        $page = Database::one('SELECT * FROM pages WHERE slug = ?', [$slug]) ?? throw new HttpException(404);
        View::show('shop/page', ['page' => $page, 'title' => $page['title']]);
    }

    public function contact(): void
    {
        View::show('shop/contact', ['title' => 'Contact us']);
    }
}
