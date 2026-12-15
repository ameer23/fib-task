
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PayoutController;
use App\Http\Middleware\DemoAdminAuth;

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


Route::middleware([DemoAdminAuth::class])
    ->prefix('admin')
    ->group(function () {
        Route::get('/payouts/create', [
            PayoutController::class, 'create'
        ])->name('payouts.create');

        Route::post('/payouts', [
            PayoutController::class, 'store'
        ])->name('payouts.store');

        Route::get('/payouts/{payout}', [
            PayoutController::class, 'show'
        ])->name('payouts.show');

        Route::post('/payouts/{payout}/confirm', [
            PayoutController::class, 'confirm'
        ])->name('payouts.confirm');

        Route::post('/payouts/{payout}/refresh', [
            PayoutController::class, 'refresh'
        ])->name('payouts.refresh');
    });

