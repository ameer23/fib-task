<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(): \Illuminate\View\View
    {
        $products = [];

        foreach (config('products') as $id => $product) {
            $products[] = [
                'id' => $id,
                ...$product,
            ];
        }

        return view('shop.index', compact('products'));
    }
}
