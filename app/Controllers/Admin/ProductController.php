<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Session;
use App\Core\UserError;
use App\Core\View;
use App\Services\Audit;
use App\Services\Auth;
use App\Services\Images;
use App\Services\Stock;

final class ProductController
{
    private const MAX_IMAGES = 8;

    public function index(): void
    {
        $q = mb_substr(input('q'), 0, 100);
        $category = input_int('category');
        $from = 'FROM products p JOIN categories c ON c.id = p.category_id WHERE 1 = 1';
        $params = [];
        if ($q !== '') {
            $from .= ' AND (p.name LIKE ? OR p.brand LIKE ? OR EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.sku LIKE ?))';
            array_push($params, ...array_fill(0, 3, Database::like($q)));
        }
        if ($category > 0) {
            $from .= ' AND (c.id = ? OR c.parent_id = ?)';
            array_push($params, $category, $category);
        }
        View::show('admin/products', [
            'result' => Database::paginate(
                'p.*, c.name AS category_name,
                 (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY i.sort_order, i.id LIMIT 1) AS image,
                 (SELECT MIN(price) FROM product_variants v WHERE v.product_id = p.id AND v.is_active = 1) AS price,
                 (SELECT COALESCE(SUM(stock), 0) FROM product_variants v WHERE v.product_id = p.id AND v.is_active = 1) AS stock',
                $from,
                $params,
                'p.id DESC',
                input_int('page', 1),
                25
            ),
            'categories' => self::categoryOptions(),
            'q' => $q,
            'category' => $category,
            'title' => 'Products',
        ], 'admin');
    }

    public function create(): void
    {
        $this->form(['id' => 0, 'category_id' => 0, 'name' => '', 'brand' => '', 'summary' => '', 'description' => '', 'is_active' => 1, 'is_featured' => 0], [], '', []);
    }

    public function edit(int $id): void
    {
        $product = $this->find($id);
        $attributes = Database::all('SELECT name, value FROM product_attributes WHERE product_id = ? ORDER BY id', [$id]);
        $this->form(
            $product,
            Database::all('SELECT * FROM product_variants WHERE product_id = ? ORDER BY sort_order, id', [$id]),
            implode("\n", array_map(static fn (array $a): string => "{$a['name']}: {$a['value']}", $attributes)),
            []
        );
    }

    public function store(): void
    {
        $this->save(0);
    }

    public function update(int $id): void
    {
        $this->find($id);
        $this->save($id);
    }

    public function delete(int $id): void
    {
        $product = $this->find($id);
        $images = Database::column('SELECT path FROM product_images WHERE product_id = ?', [$id]);
        Database::run('DELETE FROM products WHERE id = ?', [$id]);
        array_map(Images::delete(...), $images);
        Audit::log('Product deleted', $product['name']);
        Session::flash('success', 'Product deleted. Past orders keep their record of it.');
        redirect('/admin/products');
    }

    public static function categoryOptions(): array
    {
        return Database::all(
            'SELECT c.id, IF(p.id IS NULL, c.name, CONCAT(p.name, \' > \', c.name)) AS label FROM categories c
             LEFT JOIN categories p ON p.id = c.parent_id ORDER BY COALESCE(p.sort_order, c.sort_order), COALESCE(p.name, c.name), p.id IS NOT NULL, c.sort_order, c.name'
        );
    }

    private function find(int $id): array
    {
        return Database::one('SELECT * FROM products WHERE id = ?', [$id]) ?? throw new HttpException(404);
    }

    private function form(array $product, array $variants, string $attributes, array $errors): void
    {
        View::show('admin/product-form', [
            'product' => $product,
            'variants' => $variants,
            'attributes' => $attributes,
            'images' => $product['id'] ? Database::all('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id', [$product['id']]) : [],
            'categories' => self::categoryOptions(),
            'errors' => $errors,
            'title' => $product['id'] ? 'Edit product' : 'New product',
        ], 'admin', $errors ? 422 : 200);
    }

    private function save(int $id): void
    {
        $errors = [];
        $data = [
            'name' => input('name'),
            'brand' => mb_substr(input('brand'), 0, 100),
            'category_id' => input_int('category_id'),
            'summary' => mb_substr(input('summary'), 0, 500),
            'description' => mb_substr(input('description'), 0, 15000),
            'is_active' => input('is_active') === '1' ? 1 : 0,
            'is_featured' => input('is_featured') === '1' ? 1 : 0,
        ];
        if ($data['name'] === '' || mb_strlen($data['name']) > 190) {
            $errors[] = 'Enter a product name.';
        }
        if (!Database::value('SELECT 1 FROM categories WHERE id = ?', [$data['category_id']])) {
            $errors[] = 'Choose a category. If there are none yet, add one under Categories first.';
        }
        [$variants, $variantErrors] = $this->readVariants($id);
        $attributes = $this->readAttributes(input('attributes'));
        array_push($errors, ...$variantErrors);

        $newImages = [];
        if (!$errors) {
            $kept = (int) Database::value('SELECT COUNT(*) FROM product_images WHERE product_id = ?', [$id]) - count(input_list('remove_images'));
            $uploads = Images::uploaded('images');
            try {
                if ($kept + count($uploads) > self::MAX_IMAGES) {
                    throw new UserError('A product can have up to ' . self::MAX_IMAGES . ' images.');
                }
                foreach ($uploads as $file) {
                    $newImages[] = Images::store($file);
                }
                $removed = [];
                $savedId = Database::transaction(function () use ($id, $data, $variants, $attributes, $newImages, &$removed): int {
                    $removed = [];
                    return $this->write($id, $data, $variants, $attributes, $newImages, $removed);
                });
                array_map(Images::delete(...), $removed);
                Audit::log($id ? 'Product updated' : 'Product created', $data['name']);
                Session::flash('success', 'Product saved.');
                redirect("/admin/products/$savedId");
            } catch (UserError $e) {
                $errors[] = $e->getMessage();
            } catch (\PDOException $e) {
                if (!Database::isDuplicate($e)) {
                    throw $e;
                }
                $errors[] = 'One of those SKUs is already used by another item.';
            }
            array_map(Images::delete(...), $newImages);
        }
        $this->form($data + ['id' => $id], $variants, input('attributes'), $errors);
    }

    private function write(int $id, array $data, array $variants, array $attributes, array $newImages, array &$removed): int
    {
        if ($id) {
            Database::update('products', $data, $id);
        } else {
            $slug = slugify($data['name']);
            if (Database::value('SELECT 1 FROM products WHERE slug = ?', [$slug])) {
                $slug .= '-' . bin2hex(random_bytes(3));
            }
            $id = Database::insert('products', $data + ['slug' => $slug]);
        }
        foreach ($variants as $i => $variant) {
            $row = array_intersect_key($variant, array_flip(['size', 'colour', 'sku', 'price', 'mrp', 'low_stock_at', 'is_active'])) + ['sort_order' => $i];
            if ($variant['id']) {
                Database::update('product_variants', $row, $variant['id']);
                continue;
            }
            $variantId = Database::insert('product_variants', $row + ['product_id' => $id]);
            if ($variant['stock'] > 0) {
                Stock::change($variantId, $variant['stock'], 'Opening stock', Auth::id());
            }
        }
        Database::run('DELETE FROM product_attributes WHERE product_id = ?', [$id]);
        foreach ($attributes as [$name, $value]) {
            Database::insert('product_attributes', ['product_id' => $id, 'name' => $name, 'value' => $value]);
        }
        foreach (input_list('remove_images') as $imageId) {
            $path = Database::value('SELECT path FROM product_images WHERE id = ? AND product_id = ?', [(int) $imageId, $id]);
            if ($path !== null) {
                Database::run('DELETE FROM product_images WHERE id = ?', [(int) $imageId]);
                $removed[] = $path;
            }
        }
        $order = (int) Database::value('SELECT COALESCE(MAX(sort_order), -1) FROM product_images WHERE product_id = ?', [$id]);
        foreach ($newImages as $path) {
            Database::insert('product_images', ['product_id' => $id, 'path' => $path, 'sort_order' => ++$order]);
        }
        $main = input_int('main_image');
        if ($main) {
            Database::run('UPDATE product_images SET sort_order = IF(id = ?, 0, sort_order + 1) WHERE product_id = ?', [$main, $id]);
        }
        return $id;
    }

    /** @return array{list<array<string,mixed>>,list<string>} */
    private function readVariants(int $productId): array
    {
        $existing = Database::run('SELECT id, stock FROM product_variants WHERE product_id = ?', [$productId])->fetchAll(\PDO::FETCH_KEY_PAIR);
        $variants = [];
        $errors = [];
        $skus = [];
        $rows = is_array($_POST['variants'] ?? null) ? array_slice($_POST['variants'], 0, 100) : [];
        foreach (array_values($rows) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $text = static fn (string $key): string => is_string($row[$key] ?? null) && mb_check_encoding($row[$key], 'UTF-8') ? trim($row[$key]) : '';
            $id = (int) $text('id');
            if ($id && !array_key_exists($id, $existing)) {
                continue;
            }
            if (!$id && $text('sku') === '' && $text('price') === '' && $text('size') === '' && $text('colour') === '') {
                continue;
            }
            $line = 'Option ' . (count($variants) + 1) . ': ';
            $price = parse_money($text('price'));
            $mrp = $text('mrp') === '' ? 0 : parse_money($text('mrp'));
            $sku = strtoupper($text('sku')) ?: 'SKU-' . strtoupper(bin2hex(random_bytes(4)));
            if (!$price) {
                $errors[] = $line . 'enter a price above zero, such as 149.50.';
            }
            if ($mrp === null || $mrp > 0 && $price && $mrp < $price) {
                $errors[] = $line . 'the MRP must be a valid amount and not lower than the price.';
            }
            if (!preg_match('/^[A-Z0-9._\-\/]{1,60}$/', $sku)) {
                $errors[] = $line . 'the SKU can use letters, numbers, dots, dashes and slashes.';
            }
            if (isset($skus[$sku])) {
                $errors[] = $line . 'this SKU is repeated.';
            }
            $skus[$sku] = true;
            $variants[] = [
                'id' => $id, 'sku' => $sku, 'price' => $price ?? 0, 'mrp' => $mrp ?? 0,
                'size' => mb_substr($text('size'), 0, 50), 'colour' => mb_substr($text('colour'), 0, 50),
                'stock' => $id ? (int) $existing[$id] : max(0, min(1000000, (int) $text('stock'))),
                'low_stock_at' => max(0, min(1000000, (int) $text('low_stock_at'))),
                'is_active' => $text('is_active') === '1' ? 1 : 0,
            ];
        }
        if (!$variants) {
            $errors[] = 'Add at least one option with a price. For a product without sizes, leave size and colour empty.';
        }
        return [$variants, $errors];
    }

    /** @return list<array{string,string}> */
    private function readAttributes(string $text): array
    {
        $list = [];
        foreach (array_slice(preg_split('/\R/', $text) ?: [], 0, 30) as $line) {
            [$name, $value] = array_map('trim', array_pad(explode(':', $line, 2), 2, ''));
            if ($name !== '' && $value !== '') {
                $list[] = [mb_substr($name, 0, 60), mb_substr($value, 0, 120)];
            }
        }
        return $list;
    }
}
