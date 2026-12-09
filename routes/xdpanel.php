<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\XDPanel\Http\Controllers\SiteController;

/*
|--------------------------------------------------------------------------
| XD Panel public site
|--------------------------------------------------------------------------
|
| Halaman publik (tanpa login). Didaftarkan sebelum routes/base.php di
| RouteServiceProvider supaya tidak tertangkap catch-all React.
|
*/

Route::get('/', [SiteController::class, 'landing'])->name('xd.landing');
Route::get('/plans', [SiteController::class, 'plans'])->name('xd.plans');
