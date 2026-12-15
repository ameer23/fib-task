
<?php

use App\Http\Controllers\ShopController;
use App\Http\Controllers\CheckoutController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ShopController::class, 'index'])
    ->name('shop.index');

Route::post('/checkout', [CheckoutController::class, 'store'])
    ->name('checkout.store');

Route::get('/checkout/{order}', [CheckoutController::class, 'show'])
    ->name('checkout.show');
