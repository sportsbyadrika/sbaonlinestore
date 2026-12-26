<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;
use App\Core\UserError;
use App\Core\View;
use App\Services\Auth;
use App\Services\Cart;
use App\Services\Orders;

final class CartController
{
    public function add(): void
    {
        $variantId = input_int('variant_id');
        $quantity = max(1, min(999, input_int('quantity', 1)));
        $buyNow = input('buy_now') === '1';
        if (!Auth::check()) {
            Session::set('pending_cart', ['variant_id' => $variantId, 'quantity' => $quantity, 'buy_now' => $buyNow]);
            Session::flash('info', 'Sign in or create an account to continue. Your item will be waiting in the cart.');
            redirect('/login');
        }
        Cart::add(Auth::id(), $variantId, $quantity);
        if ($buyNow) {
            redirect('/checkout');
        }
        Session::flash('success', 'Added to your cart.');
        redirect('/cart');
    }

    public function show(): void
    {
        View::show('shop/cart', ['cart' => Cart::contents(Auth::id()), 'title' => setting('label_cart')]);
    }

    public function update(): void
    {
        Cart::set(Auth::id(), input_int('variant_id'), input_int('quantity', 1));
        redirect('/cart');
    }

    public function remove(): void
    {
        Cart::remove(Auth::id(), input_int('variant_id'));
        Session::flash('success', 'Item removed.');
        redirect('/cart');
    }

    public function checkout(): void
    {
        $cart = Cart::contents(Auth::id());
        if (!$cart['ready']) {
            Session::flash('error', $cart['items'] ? 'Please fix the marked items before checking out.' : 'Your cart is empty.');
            redirect('/cart');
        }
        View::show('shop/checkout', [
            'cart' => $cart,
            'addresses' => Database::all('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC', [Auth::id()]),
            'title' => 'Checkout',
        ]);
    }

    public function place(): void
    {
        $address = Database::one('SELECT * FROM addresses WHERE id = ? AND user_id = ?', [input_int('address_id'), Auth::id()]);
        if ($address === null) {
            throw new UserError('Please choose a delivery address.');
        }
        if (input('payment_method') !== 'cod') {
            throw new UserError('Online payment is coming soon. Please choose cash on delivery.');
        }
        $order = Orders::place(Auth::user(), $address, mb_substr(input('note'), 0, 500), input_int('total', -1));
        Session::flash('success', 'Thank you. Your order has been placed.');
        redirect('/account/orders/' . $order['order_number']);
    }
}
