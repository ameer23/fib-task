
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PaymentController;

Route::get('/', [ShopController::class, 'index'])
    ->name('shop.index');

Route::post('/checkout', [CheckoutController::class, 'store'])
    ->name('checkout.store');

Route::get('/checkout/{order}', [CheckoutController::class, 'show'])
    ->name('checkout.show');
Route::post('/checkout/{order}/pay', [
    PaymentController::class,
    'store',
])->name('payments.store');

Route::get('/payments/{paymentAttempt}', [
    PaymentController::class,
    'show',
])->name('payments.show');

Route::post('/payments/{paymentAttempt}/refresh', [
    PaymentController::class,
    'refreshStatus',
])->name('payments.refresh');
