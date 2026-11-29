<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\MasterData\CityController;
use App\Http\Controllers\Api\V1\MasterData\CountryController;
use App\Http\Controllers\Api\V1\MasterData\OutletController;
use App\Http\Controllers\Api\V1\MasterData\ProvinceController;
use App\Http\Middleware\EnforceJsonApi;
use Illuminate\Support\Facades\Route;

Route::middleware(EnforceJsonApi::class)
    ->prefix('v1')
    ->group(function () {
        Route::post('/auth/login', [AuthController::class, 'login']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/auth/me', [AuthController::class, 'me']);
            Route::delete('/auth/logout', [AuthController::class, 'logout']);
            Route::get('/countries', [CountryController::class, 'index']);
            Route::post('/countries', [CountryController::class, 'store']);
            Route::get('/countries/{country}', [CountryController::class, 'show']);
            Route::patch('/countries/{country}', [CountryController::class, 'update']);
            Route::post('/countries/{country}/activate', [CountryController::class, 'activate']);
            Route::post('/countries/{country}/deactivate', [CountryController::class, 'deactivate']);

            Route::get('/provinces', [ProvinceController::class, 'index']);
            Route::post('/provinces', [ProvinceController::class, 'store']);
            Route::get('/provinces/{province}', [ProvinceController::class, 'show']);
            Route::patch('/provinces/{province}', [ProvinceController::class, 'update']);
            Route::post('/provinces/{province}/activate', [ProvinceController::class, 'activate']);
            Route::post('/provinces/{province}/deactivate', [ProvinceController::class, 'deactivate']);

            Route::get('/cities', [CityController::class, 'index']);
            Route::post('/cities', [CityController::class, 'store']);
            Route::get('/cities/{city}', [CityController::class, 'show']);
            Route::patch('/cities/{city}', [CityController::class, 'update']);
            Route::post('/cities/{city}/activate', [CityController::class, 'activate']);
            Route::post('/cities/{city}/deactivate', [CityController::class, 'deactivate']);

            Route::get('/outlets', [OutletController::class, 'index']);
            Route::post('/outlets', [OutletController::class, 'store']);
            Route::get('/outlets/{outlet}', [OutletController::class, 'show']);
            Route::patch('/outlets/{outlet}', [OutletController::class, 'update']);
            Route::post('/outlets/{outlet}/activate', [OutletController::class, 'activate']);
            Route::post('/outlets/{outlet}/deactivate', [OutletController::class, 'deactivate']);
        });
    });
