<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Session;
use App\Core\UserError;
use App\Core\View;
use App\Services\Audit;

final class CategoryController
{
    public function index(): void
    {
        View::show('admin/categories', [
            'categories' => Database::all(
                'SELECT c.*, p.name AS parent_name, (SELECT COUNT(*) FROM products x WHERE x.category_id = c.id) AS products
                 FROM categories c LEFT JOIN categories p ON p.id = c.parent_id
                 ORDER BY COALESCE(p.sort_order, c.sort_order), COALESCE(p.name, c.name), p.id IS NOT NULL, c.sort_order, c.name'
            ),
            'editing' => Database::one('SELECT * FROM categories WHERE id = ?', [input_int('edit')]),
            'title' => 'Categories',
        ], 'admin');
    }

    public function save(): void
    {
        $id = input_int('id');
        $name = input('name');
        $parent = input_int('parent_id') ?: null;
        if ($name === '' || mb_strlen($name) > 100) {
            throw new UserError('Enter a category name.');
        }
        // Two levels only: a parent must be a top-level category, and a parent can't become a child.
        if ($parent !== null && ($parent === $id
            || !Database::value('SELECT 1 FROM categories WHERE id = ? AND parent_id IS NULL', [$parent])
            || $id && Database::value('SELECT 1 FROM categories WHERE parent_id = ? LIMIT 1', [$id]))) {
            throw new UserError('Choose a top-level category as the parent. A category that has its own sub-categories must stay at the top level.');
        }
        $data = [
            'name' => $name,
            'parent_id' => $parent,
            'sort_order' => max(-9999, min(9999, input_int('sort_order'))),
            'in_menu' => input('in_menu') === '1' ? 1 : 0,
            'is_active' => input('is_active') === '1' ? 1 : 0,
        ];
        if ($id) {
            Database::update('categories', $data, $id);
        } else {
            $slug = slugify($name);
            if (Database::value('SELECT 1 FROM categories WHERE slug = ?', [$slug])) {
                $slug .= '-' . bin2hex(random_bytes(2));
            }
            Database::insert('categories', $data + ['slug' => $slug]);
        }
        Audit::log('Category saved', $name);
        Session::flash('success', 'Category saved.');
        redirect('/admin/categories');
    }

    public function delete(int $id): void
    {
        if (Database::value('SELECT 1 FROM products WHERE category_id = ? LIMIT 1', [$id]) || Database::value('SELECT 1 FROM categories WHERE parent_id = ? LIMIT 1', [$id])) {
            throw new UserError('Move or delete this category\'s products and sub-categories first, or hide it instead.');
        }
        Database::run('DELETE FROM categories WHERE id = ?', [$id]);
        Audit::log('Category deleted', "#$id");
        Session::flash('success', 'Category deleted.');
        redirect('/admin/categories');
    }
}
