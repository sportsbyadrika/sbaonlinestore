<?php

declare(strict_types=1);

use App\Core\Env;
use App\Core\HttpException;
use App\Core\Router;
use App\Core\Session;
use App\Core\UserError;
use App\Core\View;

require dirname(__DIR__) . '/app/bootstrap.php';

header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
if (Env::isHttps()) {
    header('Strict-Transport-Security: max-age=31536000');
}

try {
    // One address per page: no .php in URLs and no trailing slash.
    $requested = (string) parse_url('http://x' . ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    if (str_contains($requested, '.php')) {
        throw new HttpException(404);
    }
    Session::start();
    $router = new Router();
    (require BASE_PATH . '/app/routes.php')($router);
    $router->dispatch($_SERVER['REQUEST_METHOD'], current_path());
} catch (UserError $e) {
    // Expected problem: tell the visitor and put them back where they were.
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        View::show('errors/page', ['status' => 400, 'title' => 'Something needs attention', 'message' => $e->getMessage()], 'shop', 400);
    } else {
        Session::flash('error', $e->getMessage());
        $back = parse_url($_SERVER['HTTP_REFERER'] ?? '');
        $sameHost = ($back['host'] ?? '') === parse_url(Env::get('APP_URL'), PHP_URL_HOST);
        $path = $sameHost ? ($back['path'] ?? '/') . (isset($back['query']) ? '?' . $back['query'] : '') : '/';
        $base = Env::basePath();
        redirect($base !== '' && str_starts_with($path, $base) ? (substr($path, strlen($base)) ?: '/') : $path);
    }
} catch (HttpException $e) {
    $titles = [403 => 'Not allowed', 404 => 'Page not found', 405 => 'Not allowed'];
    View::show('errors/page', [
        'status' => $e->status,
        'title' => $titles[$e->status] ?? 'Something went wrong',
        'message' => $e->getMessage() ?: ($e->status === 404 ? 'We could not find that page. It may have moved.' : 'You do not have access to this page.'),
    ], session_status() === PHP_SESSION_ACTIVE ? 'shop' : null, $e->status);
} catch (Throwable $e) {
    error_log((string) $e);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(500);
    // Static on purpose: the database itself may be what failed.
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Temporarily unavailable</title><h1>Sorry, something went wrong</h1><p>Please try again in a few minutes.</p>';
    if (Env::isLocal()) {
        echo '<pre>' . htmlspecialchars((string) $e) . '</pre>';
    }
}
