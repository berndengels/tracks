<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
//use App\Http\Controllers\TrackController;
use App\Http\Controllers\RouteController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\Admin\AdminMediaController;
use App\Http\Controllers\Admin\AdminRouteController;
use App\Http\Controllers\Admin\AdminRouteGroupController;
use App\Http\Controllers\Admin\AdminTrackController;
use App\Http\Controllers\Admin\AdminTrackGroupController;

require __DIR__.'/auth.php';
Route::delete('register');

Route::group([
    'middleware'    => 'auth',
    'prefix' => 'admin',
    'as'    => 'admin.',
], function () {
    Route::get('', fn() => view('admin.dashboard'))->name('dashboard');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('routes', AdminRouteController::class)->except(['show']);
	Route::resource('tracks', AdminTrackController::class)->except(['show']);
    Route::resource('media', AdminMediaController::class)->except(['show','create']);
	Route::resource('route-groups', AdminRouteGroupController::class)->except(['show']);
	Route::resource('track-groups', AdminTrackGroupController::class)->except(['show']);

    Route::get('media/sanitize', [AdminMediaController::class, 'sanitize'])->name('media.sanitize');
	Route::post('/route-groups/{routeGroup}/sync-routes', [AdminRouteGroupController::class, 'syncItems'])->name('route-groups.sync-items');
	Route::post('/track-groups/{trackGroup}/sync-map', [AdminTrackGroupController::class, 'syncItems'])->name('track-groups.sync-items');

	// toggles
    Route::post('tracks/toggle/{track}', [AdminTrackController::class, 'toggle'])->name('tracks.toggle');
    Route::post('media/toggle/{medium}', [AdminMediaController::class, 'toggle'])->name('media.toggle');
});

Route::middleware('guest')->group(function () {
    Route::get('/{year?}', [MapController::class, 'index'])->name('map');
//	Route::get('map', [MapController::class, 'index'])->name('map');
	Route::get('routes/{route}', [RouteController::class, 'exportGpx'])->name('routes.exportGpx');
});
