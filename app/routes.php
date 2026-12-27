<?php

declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\OrderController;
use App\Controllers\Admin\PageController;
use App\Controllers\Admin\ProductController;
use App\Controllers\Admin\ReportController;
use App\Controllers\Admin\SettingController;
use App\Controllers\Admin\StockController;
use App\Controllers\Admin\UserController;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\ShopController;
use App\Core\Router;

return static function (Router $r): void {
    // Storefront: open to everyone
    $r->get('/', [ShopController::class, 'home']);
    $r->get('/products', [ShopController::class, 'products']);
    $r->get('/category/{slug}', [ShopController::class, 'category']);
    $r->get('/product/{slug}', [ShopController::class, 'product']);
    $r->get('/search/suggest', [ShopController::class, 'suggest']);
    $r->get('/page/{slug}', [ShopController::class, 'page']);
    $r->get('/contact', [ShopController::class, 'contact']);

    // Sign in, sign up, verification
    $r->get('/register', [AuthController::class, 'registerForm']);
    $r->post('/register', [AuthController::class, 'register']);
    $r->get('/verify', [AuthController::class, 'verifyForm']);
    $r->post('/verify', [AuthController::class, 'verify']);
    $r->post('/verify/resend', [AuthController::class, 'resend']);
    $r->get('/login', [AuthController::class, 'loginForm']);
    $r->get('/admin/login', [AuthController::class, 'loginForm']);
    $r->post('/login', [AuthController::class, 'login']);
    $r->post('/logout', [AuthController::class, 'logout']);
    $r->get('/forgot-password', [AuthController::class, 'forgotForm']);
    $r->post('/forgot-password', [AuthController::class, 'forgot']);
    $r->get('/reset-password', [AuthController::class, 'resetForm']);
    $r->post('/reset-password', [AuthController::class, 'reset']);

    // Cart and checkout. Adding is open so a guest's choice survives signing in.
    $r->post('/cart/add', [CartController::class, 'add']);
    $r->get('/cart', [CartController::class, 'show'], 'customer');
    $r->post('/cart/update', [CartController::class, 'update'], 'customer');
    $r->post('/cart/remove', [CartController::class, 'remove'], 'customer');
    $r->get('/checkout', [CartController::class, 'checkout'], 'customer');
    $r->post('/checkout', [CartController::class, 'place'], 'customer');

    // Customer account
    $r->get('/account', [AccountController::class, 'profile'], 'customer');
    $r->post('/account', [AccountController::class, 'saveName'], 'customer');
    $r->post('/account/password', [AccountController::class, 'savePassword'], 'customer');
    $r->post('/account/contact', [AccountController::class, 'changeContact'], 'customer');
    $r->get('/account/contact/verify', [AccountController::class, 'verifyContactForm'], 'customer');
    $r->post('/account/contact/verify', [AccountController::class, 'verifyContact'], 'customer');
    $r->get('/account/orders', [AccountController::class, 'orders'], 'customer');
    $r->get('/account/orders/{number}', [AccountController::class, 'order'], 'customer');
    $r->post('/account/orders/{number}/cancel', [AccountController::class, 'cancelOrder'], 'customer');
    $r->get('/account/addresses', [AccountController::class, 'addresses'], 'customer');
    $r->get('/account/addresses/{id}', [AccountController::class, 'editAddress'], 'customer');
    $r->post('/account/addresses', [AccountController::class, 'saveAddress'], 'customer');
    $r->post('/account/addresses/{id}/delete', [AccountController::class, 'deleteAddress'], 'customer');

    // Admin: day-to-day work, for staff and admins
    $r->get('/admin', [DashboardController::class, 'index'], 'staff');
    $r->get('/admin/search', [DashboardController::class, 'search'], 'staff');
    $r->get('/admin/orders', [OrderController::class, 'index'], 'staff');
    $r->get('/admin/orders/{id}', [OrderController::class, 'show'], 'staff');
    $r->get('/admin/orders/{id}/print', [OrderController::class, 'printable'], 'staff');
    $r->post('/admin/orders/{id}/status', [OrderController::class, 'status'], 'staff');
    $r->get('/admin/products', [ProductController::class, 'index'], 'staff');
    $r->get('/admin/products/new', [ProductController::class, 'create'], 'staff');
    $r->post('/admin/products/new', [ProductController::class, 'store'], 'staff');
    $r->get('/admin/products/{id}', [ProductController::class, 'edit'], 'staff');
    $r->post('/admin/products/{id}', [ProductController::class, 'update'], 'staff');
    $r->post('/admin/products/{id}/options', [ProductController::class, 'saveOptions'], 'staff');
    $r->post('/admin/products/{id}/images', [ProductController::class, 'addImages'], 'staff');
    $r->post('/admin/products/{id}/images/{id}', [ProductController::class, 'changeImage'], 'staff');
    $r->post('/admin/products/{id}/delete', [ProductController::class, 'delete'], 'admin');
    $r->get('/admin/categories', [CategoryController::class, 'index'], 'staff');
    $r->post('/admin/categories', [CategoryController::class, 'save'], 'staff');
    $r->post('/admin/categories/{id}/delete', [CategoryController::class, 'delete'], 'admin');
    $r->get('/admin/stock', [StockController::class, 'index'], 'staff');
    $r->get('/admin/stock/{id}', [StockController::class, 'history'], 'staff');
    $r->post('/admin/stock/{id}', [StockController::class, 'adjust'], 'staff');

    // Admin: owners only
    $r->get('/admin/reports', [ReportController::class, 'index'], 'admin');
    $r->get('/admin/reports/export', [ReportController::class, 'export'], 'admin');
    $r->get('/admin/users', [UserController::class, 'index'], 'admin');
    $r->get('/admin/users/new', [UserController::class, 'create'], 'admin');
    $r->post('/admin/users/new', [UserController::class, 'store'], 'admin');
    $r->get('/admin/users/{id}', [UserController::class, 'show'], 'admin');
    $r->post('/admin/users/{id}', [UserController::class, 'update'], 'admin');
    $r->get('/admin/settings', [SettingController::class, 'index'], 'admin');
    $r->post('/admin/settings/test', [SettingController::class, 'test'], 'admin');
    $r->get('/admin/settings/{tab}', [SettingController::class, 'show'], 'admin');
    $r->post('/admin/settings/{tab}', [SettingController::class, 'save'], 'admin');
    $r->get('/admin/pages', [PageController::class, 'index'], 'admin');
    $r->get('/admin/pages/new', [PageController::class, 'create'], 'admin');
    $r->get('/admin/pages/{id}', [PageController::class, 'edit'], 'admin');
    $r->post('/admin/pages', [PageController::class, 'save'], 'admin');
    $r->post('/admin/pages/{id}/delete', [PageController::class, 'delete'], 'admin');
    $r->get('/admin/activity', [DashboardController::class, 'activity'], 'admin');
};
