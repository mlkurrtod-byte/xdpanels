<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\XDPanel\Http\Controllers\Client\AvatarController;
use Pterodactyl\XDPanel\Http\Controllers\Client\AccountPlanController;
use Pterodactyl\XDPanel\Http\Controllers\Client\DomainController;
use Pterodactyl\XDPanel\Shop\Http\Controllers\Client\ShopClientController;
use Pterodactyl\Http\Middleware\Activity\ServerSubject;
use Pterodactyl\Http\Middleware\Api\Client\Server\AuthenticateServerAccess;

/*
|--------------------------------------------------------------------------
| XD Panel client API — prefix /api/client/xd, middleware client-api (lihat RouteServiceProvider)
|--------------------------------------------------------------------------
*/
Route::get('/subscriptions', [AccountPlanController::class, 'index'])->name('api:client.xd.subscriptions');

Route::get('/shop/plans', [ShopClientController::class, 'plans'])->name('api:client.xd.shop.plans');
Route::post('/shop/orders/{planSlug}', [ShopClientController::class, 'store'])->name('api:client.xd.shop.orders.store');

Route::post('/avatar', [AvatarController::class, 'store'])->name('api:client.xd.avatar.store');
Route::delete('/avatar', [AvatarController::class, 'delete'])->name('api:client.xd.avatar.delete');

// Custom domain per server: /api/client/xd/servers/{server}/domains
// Middleware sama dengan grup /api/client/servers/{server} bawaan (akses server + subjek activity log).
Route::group([
    'prefix' => '/servers/{server}/domains',
    'middleware' => [ServerSubject::class, AuthenticateServerAccess::class],
], function () {
    Route::get('/', [DomainController::class, 'index'])->name('api:client.xd.domains');
    Route::put('/settings', [DomainController::class, 'settings'])->name('api:client.xd.domains.settings');
    Route::post('/', [DomainController::class, 'store'])->middleware('throttle:10,1')->name('api:client.xd.domains.store');
    Route::get('/{domain}', [DomainController::class, 'view'])->whereNumber('domain')->name('api:client.xd.domains.view');
    Route::patch('/{domain}', [DomainController::class, 'update'])->whereNumber('domain')->name('api:client.xd.domains.update');
    Route::post('/{domain}/check', [DomainController::class, 'check'])->whereNumber('domain')->middleware('throttle:20,1')->name('api:client.xd.domains.check');
    Route::delete('/{domain}', [DomainController::class, 'delete'])->whereNumber('domain')->name('api:client.xd.domains.delete');
});
