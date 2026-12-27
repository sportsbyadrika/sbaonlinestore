<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\Auth;

final class Router
{
    /** @var list<array{string,string,array{class-string,string},string}> */
    private array $routes = [];

    /** @param string $access public | customer | staff | admin */
    public function get(string $pattern, array $handler, string $access = 'public'): void
    {
        $this->routes[] = ['GET', $pattern, $handler, $access];
    }

    public function post(string $pattern, array $handler, string $access = 'public'): void
    {
        $this->routes[] = ['POST', $pattern, $handler, $access];
    }

    public function dispatch(string $method, string $path): void
    {
        $method = $method === 'HEAD' ? 'GET' : $method;
        $pathExists = false;
        foreach ($this->routes as [$routeMethod, $pattern, $handler, $access]) {
            $regex = '#^' . preg_replace(['/\{id\}/', '/\{(\w+)\}/'], ['(\d{1,9})', '([A-Za-z0-9\-]+)'], $pattern) . '$#D';
            if (!preg_match($regex, $path, $matches)) {
                continue;
            }
            $pathExists = true;
            if ($routeMethod !== $method) {
                continue;
            }
            $this->authorise($access);
            // PHP drops the whole form when an upload exceeds post_max_size.
            if ($method === 'POST' && !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 1_000_000) {
                throw new UserError('Those files are too large to send together. Please upload fewer or smaller images.');
            }
            if ($method === 'POST' && !Session::csrfValid(input('_token'))) {
                throw new HttpException(403, 'This page expired. Please go back, refresh and try again.');
            }
            [$class, $action] = $handler;
            preg_match_all('/\{(\w+)\}/', $pattern, $names);
            $arguments = array_map(static fn (string $name, string $v): int|string => $name === 'id' ? (int) $v : $v, $names[1], array_slice($matches, 1));
            (new $class())->$action(...$arguments);
            return;
        }
        throw new HttpException($pathExists ? 405 : 404);
    }

    private function authorise(string $access): void
    {
        if ($access === 'public') {
            return;
        }
        if (!Auth::check()) {
            $isGet = $_SERVER['REQUEST_METHOD'] === 'GET';
            Session::set('intended', $isGet ? current_path(true) : null);
            Session::flash('info', 'Please sign in to continue.');
            redirect($access === 'customer' ? '/login' : '/admin/login');
        }
        if ($access === 'staff' && !Auth::isStaff() || $access === 'admin' && !Auth::isAdmin()) {
            // Customers are not told that an admin area exists at this address.
            throw new HttpException(Auth::isStaff() ? 403 : 404);
        }
    }
}
