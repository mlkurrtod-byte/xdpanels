<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\XDPanel\Http\Controllers\Admin\PlanController;
use Pterodactyl\XDPanel\Http\Controllers\Admin\SubscriptionController;
use Pterodactyl\XDPanel\Http\Controllers\Admin\DomainAdminController;
use Pterodactyl\XDPanel\Shop\Http\Controllers\Admin\ShopSettingsController;
use Pterodactyl\XDPanel\Shop\Http\Controllers\Admin\OrderAdminController;

/*
|--------------------------------------------------------------------------
| XD Panel admin routes — prefix /admin, middleware admin (lihat RouteServiceProvider)
|--------------------------------------------------------------------------
*/
Route::group(['prefix' => 'plans'], function () {
    Route::get('/', [PlanController::class, 'index'])->name('admin.xd.plans');
    Route::get('/new', [PlanController::class, 'create'])->name('admin.xd.plans.new');
    Route::get('/{plan:id}/edit', [PlanController::class, 'edit'])->name('admin.xd.plans.edit');

    Route::post('/', [PlanController::class, 'store']);
    Route::patch('/{plan:id}', [PlanController::class, 'update'])->name('admin.xd.plans.update');
    Route::post('/{plan:id}/toggle', [PlanController::class, 'toggle'])->name('admin.xd.plans.toggle');
    Route::post('/{plan:id}/move/{direction}', [PlanController::class, 'move'])
        ->whereIn('direction', ['up', 'down'])
        ->name('admin.xd.plans.move');

    Route::delete('/{plan:id}', [PlanController::class, 'destroy'])->name('admin.xd.plans.delete');
});

Route::group(['prefix' => 'shop'], function () {
    Route::get('/settings', [ShopSettingsController::class, 'edit'])->name('admin.xd.shop.settings');
    Route::match(['put', 'post'], '/settings', [ShopSettingsController::class, 'update'])->name('admin.xd.shop.settings.update');
    Route::post('/settings/test-cekpay', [ShopSettingsController::class, 'testCekPay'])->name('admin.xd.shop.settings.test');
    Route::get('/orders', [OrderAdminController::class, 'index'])->name('admin.xd.shop.orders');
    Route::post('/orders/{order}/retry', [OrderAdminController::class, 'retry'])->name('admin.xd.shop.orders.retry');
});

Route::group(['prefix' => 'subscriptions'], function () {
    Route::get('/', [SubscriptionController::class, 'index'])->name('admin.xd.subscriptions');
    Route::get('/{server:id}', [SubscriptionController::class, 'edit'])->name('admin.xd.subscriptions.edit');

    Route::put('/{server:id}', [SubscriptionController::class, 'update'])->name('admin.xd.subscriptions.update');
    Route::post('/{server:id}/renew', [SubscriptionController::class, 'renew'])->name('admin.xd.subscriptions.renew');
    Route::delete('/{server:id}', [SubscriptionController::class, 'destroy'])->name('admin.xd.subscriptions.delete');

    // Custom domain per server
    Route::put('/{server:id}/domains', [DomainAdminController::class, 'update'])->name('admin.xd.subscriptions.domains');
    Route::delete('/{server:id}/domains/{domain}', [DomainAdminController::class, 'destroy'])->whereNumber('domain')->name('admin.xd.subscriptions.domains.delete');
});
