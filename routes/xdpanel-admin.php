<?php

use Illuminate\Support\Facades\Route;
use Pterodactyl\XDPanel\Http\Controllers\Admin\PlanController;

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
