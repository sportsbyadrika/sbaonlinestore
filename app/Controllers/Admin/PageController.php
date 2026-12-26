<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Session;
use App\Core\View;
use App\Services\Audit;

final class PageController
{
    public const COLUMNS = ['about' => 'First footer column', 'help' => 'Second footer column', 'none' => 'Not in the footer'];

    public function index(): void
    {
        View::show('admin/pages', ['pages' => Database::all('SELECT * FROM pages ORDER BY footer_column, sort_order, title'), 'title' => 'Pages'], 'admin');
    }

    public function create(): void
    {
        View::show('admin/page-form', ['page' => ['id' => 0, 'title' => '', 'body' => '', 'footer_column' => 'help', 'sort_order' => 0], 'title' => 'New page'], 'admin');
    }

    public function edit(int $id): void
    {
        $page = Database::one('SELECT * FROM pages WHERE id = ?', [$id]) ?? throw new HttpException(404);
        View::show('admin/page-form', ['page' => $page, 'title' => 'Edit page'], 'admin');
    }

    public function save(): void
    {
        $id = input_int('id');
        $data = [
            'title' => input('title'),
            'body' => mb_substr(input('body'), 0, 15000),
            'footer_column' => isset(self::COLUMNS[input('footer_column')]) ? input('footer_column') : 'none',
            'sort_order' => max(-9999, min(9999, input_int('sort_order'))),
        ];
        if ($data['title'] === '' || mb_strlen($data['title']) > 120) {
            back_with_errors($id ? "/admin/pages/$id" : '/admin/pages/new', ['title' => 'Enter a page title.']);
        }
        if ($id) {
            Database::update('pages', $data, $id);
        } else {
            $slug = substr(slugify($data['title']), 0, 70);
            if (Database::value('SELECT 1 FROM pages WHERE slug = ?', [$slug])) {
                $slug .= '-' . bin2hex(random_bytes(2));
            }
            Database::insert('pages', $data + ['slug' => $slug]);
        }
        Audit::log('Page saved', $data['title']);
        Session::flash('success', 'Page saved.');
        redirect('/admin/pages');
    }

    public function delete(int $id): void
    {
        Database::run('DELETE FROM pages WHERE id = ?', [$id]);
        Audit::log('Page deleted', "#$id");
        Session::flash('success', 'Page deleted.');
        redirect('/admin/pages');
    }
}
