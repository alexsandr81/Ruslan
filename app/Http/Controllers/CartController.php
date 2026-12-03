<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Cart $cart)
    {
        return view('cart.index', [
            'items' => $cart->items(),
            'total' => $cart->total(),
        ]);
    }

    public function add(Request $request, Cart $cart, Product $product)
    {
        abort_unless($product->is_active && $product->purchasable, 404);

        // Товар с размерной сеткой: размер обязателен и должен быть в наличии
        $size = null;
        if ($product->has_sizes) {
            $size = trim((string) $request->input('size', ''));
            if ($size === '' || $product->stockFor($size) < 1) {
                return redirect()->to(route('product', $product) . '#buy')->withErrors(['size' => __('shop.choose_size')]);
            }
        }

        $cart->add($product, max(1, (int) $request->input('quantity', 1)), $size);

        return back()->with('status', __('shop.added_to_cart'));
    }

    public function update(Request $request, Cart $cart, string $line)
    {
        $qty = (int) $request->input('quantity', 1);
        // Менять количество можно только у позиции, которая уже лежит в корзине:
        // иначе через PATCH в корзину попадали бы товары без цены и не в наличии
        abort_unless($cart->has($line), 404);
        $cart->set($line, $qty);

        return back();
    }

    public function remove(Cart $cart, string $line)
    {
        $cart->remove($line);

        return back();
    }
}
