<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\XDPanel\Http\Controllers\Client\AvatarController;

/*
|--------------------------------------------------------------------------
| XD Panel — halaman web untuk user yang sudah login (middleware sama dengan routes/base.php)
|--------------------------------------------------------------------------
*/
Route::get('/avatars/{user:uuid}', [AvatarController::class, 'show'])->name('xd.avatar');
