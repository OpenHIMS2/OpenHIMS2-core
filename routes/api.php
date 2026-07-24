<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
| Inter-module API gateway. The same named endpoints the in-process
| ModuleApi client dispatches, exposed over HTTP so modules can be split
| across servers (config modules.api_driver=http) and integrations can be
| tested with curl. Authenticated by API key; per-endpoint scopes are
| enforced inside the gateway from the endpoint definition.
*/
Route::match(['get', 'post'], 'modules/{module}/{endpoint}', \App\Http\Controllers\ModuleApi\GatewayController::class)
    ->where(['module' => '[a-z0-9_-]+', 'endpoint' => '[a-z0-9_.\\-]+'])
    ->middleware('apikey');
