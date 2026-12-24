<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\DistrictController;
use App\Http\Controllers\Api\ProvinceController;
use Illuminate\Support\Facades\Route;

// Autentikasi
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');
    Route::post('refresh', [AuthController::class, 'refresh']);

    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

Route::middleware('auth:api')->group(function () {
    // Provinces read: semua user login
    Route::apiResource('provinces', ProvinceController::class)->only(['index', 'show']);
    Route::get('provinces/{province}/cities', [CityController::class, 'provinceCities']);

    // Cities read: semua user login
    Route::apiResource('cities', CityController::class)->only(['index', 'show']);
    Route::get('cities/{city}/districts', [DistrictController::class, 'cityDistricts']);

    // Districts read: semua user login
    Route::apiResource('districts', DistrictController::class)->only(['index', 'show']);

    // Provinces write: hanya admin
    Route::middleware('can:manage-provinces')->group(function () {
        Route::apiResource('provinces', ProvinceController::class)->except(['index', 'show']);
    });

    // Cities & Districts write: admin dan operator
    Route::middleware('can:manage-regions')->group(function () {
        Route::apiResource('cities', CityController::class)->except(['index', 'show']);
        Route::apiResource('districts', DistrictController::class)->except(['index', 'show']);
    });

    // Restore cities & districts: hanya admin
    Route::middleware('can:restore-regions')->group(function () {
        Route::post('cities/{id}/restore', [CityController::class, 'restore']);
        Route::post('districts/{id}/restore', [DistrictController::class, 'restore']);
    });
});
