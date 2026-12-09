<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\XDPanel\Http\Controllers\Client\AvatarController;
use Pterodactyl\XDPanel\Http\Controllers\Client\AccountPlanController;

/*
|--------------------------------------------------------------------------
| XD Panel client API — prefix /api/client/xd, middleware client-api (lihat RouteServiceProvider)
|--------------------------------------------------------------------------
*/
Route::get('/subscriptions', [AccountPlanController::class, 'index'])->name('api:client.xd.subscriptions');

Route::post('/avatar', [AvatarController::class, 'store'])->name('api:client.xd.avatar.store');
Route::delete('/avatar', [AvatarController::class, 'delete'])->name('api:client.xd.avatar.delete');
