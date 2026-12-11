<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ApiTrackController;
use App\Http\Controllers\Api\ApiRouteController;
use App\Http\Controllers\Api\ApiRoutePointController;
use App\Http\Controllers\Api\ApiUploadController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
/*
Route::group([
	'as'        => 'planner.',
	'middleware' => ['auth:sanctum'],
], function () {
	Route::resource('route-planner-data', ApiRoutePointController::class);
	Route::post('route-planner-data/{routePlanner}', [ApiRoutePointController::class, 'storePoints']);
});
*/
Route::resource('routes', ApiRouteController::class);
Route::resource('route-points', ApiRoutePointController::class);

Route::post('route-points/{route}', [ApiRoutePointController::class, 'storePoints']);
Route::post('routes/{route}', [ApiRouteController::class, 'get']);
Route::put('upload/{model}/{name?}/{modulo?}', [ApiUploadController::class, 'upload']);

//Route::get('route-planner-data/{routePlanner}', [ApiRoutePointController::class, 'index']);
Route::post('tracks', [ApiTrackController::class, 'index']);
