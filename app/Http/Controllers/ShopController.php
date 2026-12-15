<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(): View
    {
        $products = [
            [
                'id' => 1,
                'name' => 'Wireless Headphones',
                'price' => 75000,
                'description' => 'Comfortable wireless headphones.',
                'icon' => '🎧',
            ],
            [
                'id' => 2,
                'name' => 'Gaming Keyboard',
                'price' => 100000,
                'description' => 'Mechanical gaming keyboard.',
                'icon' => '⌨️',
            ],
            [
                'id' => 3,
                'name' => 'Wireless Mouse',
                'price' => 35000,
                'description' => 'Ergonomic wireless mouse.',
                'icon' => '🖱️',
            ],
        ];

        return view('shop.index', compact('products'));
    }
}
