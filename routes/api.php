
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\CategoryController;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Authentication API
    |--------------------------------------------------------------------------
    */

    Route::prefix('auth')->group(function () {

        // Public routes
        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:5,1');

        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1');

        // Protected routes
        Route::middleware('auth:sanctum')->group(function () {

            Route::post('/logout', [AuthController::class, 'logout']);

            Route::get('/profile', [AuthController::class, 'profile']);

        });

    });

    /*
    |--------------------------------------------------------------------------
    | Product API
    |--------------------------------------------------------------------------
    */

    Route::get('/products', [ProductController::class, 'index']);

    Route::get('/products/{slug}', [ProductController::class, 'show']);

    /*
    |--------------------------------------------------------------------------
    | Category API
    |--------------------------------------------------------------------------
    */

    Route::get('/categories', [CategoryController::class, 'index']);

    Route::get('/categories/{slug}', [CategoryController::class, 'show']);

        /*
    |--------------------------------------------------------------------------
    | Cart API
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth:sanctum')->group(function () {

        Route::get('/cart', [CartController::class, 'index']);

        Route::post('/cart/items', [CartController::class, 'store']);

        Route::put('/cart/items/{id}', [CartController::class, 'update']);

        Route::delete('/cart/items/{id}', [CartController::class, 'destroy']);

        Route::delete('/cart', [CartController::class, 'clear']);

    });

});
