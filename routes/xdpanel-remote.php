<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\XDPanel\Http\Controllers\Remote\DomainSyncController;

/*
|--------------------------------------------------------------------------
| XD Panel remote API - prefix /api/remote/xd, middleware daemon (token node, sama seperti Wings)
|--------------------------------------------------------------------------
| Dipakai agen sinkron Caddy di node: scripts/xdpanel-domains/xdpanel-domain-sync.sh
*/
Route::get('/domains', [DomainSyncController::class, 'index'])->name('api:remote.xd.domains');
Route::post('/domains/status', [DomainSyncController::class, 'status'])->name('api:remote.xd.domains.status');