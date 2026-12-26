<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class Catalog
{
    public const SORTS = [
        'featured' => ['Featured', 'p.is_featured DESC, p.id DESC'],
        'newest' => ['Newest first', 'p.id DESC'],
        'price-low' => ['Price: low to high', 'price ASC, p.id DESC'],
        'price-high' => ['Price: high to low', 'price DESC, p.id DESC'],
        'name' => ['Name: A to Z', 'p.name ASC'],
    ];

    private const CARD = 'p.id, p.name, p.slug, p.brand,
        (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY i.sort_order, i.id LIMIT 1) AS image,
        MIN(v.price) AS price, MAX(v.price) AS max_price, SUM(v.stock) AS stock, COUNT(v.id) AS variants,
        (SELECT x.mrp FROM product_variants x WHERE x.product_id = p.id AND x.is_active = 1 ORDER BY x.price, x.id LIMIT 1) AS mrp';

    private const LIVE = 'FROM products p
        JOIN categories c ON c.id = p.category_id AND c.is_active = 1
        LEFT JOIN categories pc ON pc.id = c.parent_id
        JOIN product_variants v ON v.product_id = p.id AND v.is_active = 1
        WHERE p.is_active = 1 AND (pc.id IS NULL OR pc.is_active = 1)';

    public static function menu(): array
    {
        static $menu = null;
        return $menu ??= Database::all('SELECT * FROM categories WHERE is_active = 1 AND in_menu = 1 AND parent_id IS NULL ORDER BY sort_order, name');
    }

    public static function children(int $categoryId): array
    {
        return Database::all('SELECT * FROM categories WHERE parent_id = ? AND is_active = 1 ORDER BY sort_order, name', [$categoryId]);
    }

    public static function categoryBySlug(string $slug): ?array
    {
        return Database::one(
            'SELECT c.*, p.name AS parent_name, p.slug AS parent_slug FROM categories c LEFT JOIN categories p ON p.id = c.parent_id
             WHERE c.slug = ? AND c.is_active = 1 AND (p.id IS NULL OR p.is_active = 1)',
            [$slug]
        );
    }

    public static function cards(string $extraWhere, array $params, string $order, int $limit): array
    {
        return Database::all('SELECT ' . self::CARD . ' ' . self::LIVE . " AND $extraWhere GROUP BY p.id ORDER BY $order LIMIT $limit", $params);
    }

    /**
     * Product listing with filters, plus the filter choices themselves. Choices are counted on the
     * search and category only, so ticking one brand doesn't hide the others.
     *
     * @param array{q:string,category:?int,brands:list<string>,sizes:list<string>,colours:list<string>,attrs:array<string,list<string>>,min:?int,max:?int,in_stock:bool,sort:string,page:int} $f
     */
    public static function search(array $f): array
    {
        $where = '';
        $params = [];
        if ($f['category'] !== null) {
            $where .= ' AND (c.id = ? OR c.parent_id = ?)';
            array_push($params, $f['category'], $f['category']);
        }
        foreach (array_slice(preg_split('/\s+/u', $f['q'], -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 8) as $word) {
            $where .= ' AND (p.name LIKE ? OR p.brand LIKE ? OR p.summary LIKE ? OR c.name LIKE ? OR pc.name LIKE ? OR v.sku LIKE ?
                OR EXISTS (SELECT 1 FROM product_attributes a WHERE a.product_id = p.id AND a.value LIKE ?))';
            array_push($params, ...array_fill(0, 7, Database::like($word)));
        }
        $baseWhere = $where;
        $baseParams = $params;

        foreach (['p.brand' => $f['brands'], 'v.size' => $f['sizes'], 'v.colour' => $f['colours']] as $column => $values) {
            if ($values) {
                $where .= " AND $column IN (" . implode(',', array_fill(0, count($values), '?')) . ')';
                array_push($params, ...$values);
            }
        }
        foreach ($f['attrs'] as $name => $values) {
            $where .= ' AND EXISTS (SELECT 1 FROM product_attributes a WHERE a.product_id = p.id AND a.name = ? AND a.value IN ('
                . implode(',', array_fill(0, count($values), '?')) . '))';
            array_push($params, $name, ...$values);
        }
        if ($f['min'] !== null) {
            $where .= ' AND v.price >= ?';
            $params[] = $f['min'];
        }
        if ($f['max'] !== null) {
            $where .= ' AND v.price <= ?';
            $params[] = $f['max'];
        }
        if ($f['in_stock']) {
            $where .= ' AND v.stock > 0';
        }

        $perPage = 24;
        $total = (int) Database::value('SELECT COUNT(DISTINCT p.id) ' . self::LIVE . $where, $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $f['page']), $pages);
        $order = (self::SORTS[$f['sort']] ?? self::SORTS['featured'])[1];
        $rows = Database::all(
            'SELECT ' . self::CARD . ' ' . self::LIVE . $where . " GROUP BY p.id ORDER BY $order LIMIT $perPage OFFSET " . ($page - 1) * $perPage,
            $params
        );
        $facet = static fn (string $column): array => Database::all(
            "SELECT $column AS value, COUNT(DISTINCT p.id) AS n " . self::LIVE . $baseWhere . " AND $column <> '' GROUP BY $column ORDER BY MIN(v.sort_order), $column LIMIT 40",
            $baseParams
        );
        $attributes = [];
        $attributeRows = Database::all(
            'SELECT pa.name, pa.value, COUNT(DISTINCT p.id) AS n
             FROM product_attributes pa JOIN (SELECT DISTINCT p.id ' . self::LIVE . $baseWhere . ') p ON p.id = pa.product_id
             GROUP BY pa.name, pa.value ORDER BY pa.name, pa.value LIMIT 200',
            $baseParams
        );
        foreach ($attributeRows as $row) {
            $attributes[$row['name']][] = $row;
        }
        // A specification with a single value, or a different value on every product, is no use as a filter.
        $attributes = array_filter($attributes, static fn (array $v): bool => count($v) > 1 && count($v) <= 12);

        return [
            'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage,
            'facets' => ['brands' => $facet('p.brand'), 'sizes' => $facet('v.size'), 'colours' => $facet('v.colour'), 'attributes' => $attributes],
        ];
    }

    public static function product(string $slug): ?array
    {
        $product = Database::one(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, pc.name AS parent_name, pc.slug AS parent_slug
             FROM products p JOIN categories c ON c.id = p.category_id AND c.is_active = 1
             LEFT JOIN categories pc ON pc.id = c.parent_id
             WHERE p.slug = ? AND p.is_active = 1 AND (pc.id IS NULL OR pc.is_active = 1)',
            [$slug]
        );
        if ($product === null) {
            return null;
        }
        $id = $product['id'];
        $product['images'] = Database::column('SELECT path FROM product_images WHERE product_id = ? ORDER BY sort_order, id', [$id]);
        $product['variants'] = Database::all('SELECT * FROM product_variants WHERE product_id = ? AND is_active = 1 ORDER BY sort_order, id', [$id]);
        $product['attributes'] = Database::all('SELECT name, value FROM product_attributes WHERE product_id = ? ORDER BY id', [$id]);
        return $product;
    }
}
