<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $products = config('products');

        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::in(array_keys($products)),
            ],
            'checkout_key' => ['required', 'uuid'],
        ]);



        $productId = (int) $validated['product_id'];
        $product = $products[$productId];

        $order = Order::query()->createOrFirst(
            [
                'checkout_key' => $validated['checkout_key'],
            ],
            [
                'product_id' => $productId,
                'product_name' => $product['name'],
                'amount' => $product['price'],
                'currency' => 'IQD',
                'status' => 'PENDING',
            ]
        );

        if ($order->product_id !== $productId) {
            abort(409, 'Checkout request conflict.');
        }
        $request->session()->put("checkout_order_{$order->id}", true);
        return redirect()->route('checkout.show', $order);
    }

    public function show(Order $order): View
    {
        abort_unless(
            session("checkout_order_{$order->id}", false),
            403
        );

        return view('checkout.show', compact('order'));
    }
}
