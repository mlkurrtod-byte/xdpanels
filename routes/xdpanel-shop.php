<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\XDPanel\Shop\Http\Controllers\OrderController;
use Pterodactyl\XDPanel\Shop\Http\Controllers\InvoiceController;
use Pterodactyl\XDPanel\Shop\Http\Controllers\UsernameCheckController;
use Pterodactyl\XDPanel\Shop\Http\Controllers\Webhooks\CekPayWebhookController;

/*
|--------------------------------------------------------------------------
| XD Panel — shop & invoice (publik + webhook)
|--------------------------------------------------------------------------
*/

Route::get('/api/webhooks/cekpay', fn () => response()->json(['ok' => true]));
Route::post('/api/webhooks/cekpay', CekPayWebhookController::class);

Route::get('/api/shop/username/check', UsernameCheckController::class)
    ->middleware('throttle:30,1')
    ->name('xd.shop.username.check');

Route::get('/order/{plan:slug}', [OrderController::class, 'show'])->name('xd.shop.order');
Route::post('/order/{plan:slug}', [OrderController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('xd.shop.order.store');

Route::get('/invoice/{order}', [InvoiceController::class, 'show'])->name('xd.shop.invoice');
Route::post('/invoice/{order}/pay', [InvoiceController::class, 'pay'])->name('xd.shop.invoice.pay');
Route::get('/invoice/{order}/status', [InvoiceController::class, 'status'])->name('xd.shop.invoice.status');
Route::get('/order/complete/{order}', [InvoiceController::class, 'complete'])->name('xd.shop.complete');