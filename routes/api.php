<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\V1\AdminUserController;
use App\Http\Controllers\Api\V1\AdminReportController;
use App\Http\Controllers\Api\V1\AdminDashboardController;
use App\Http\Controllers\Api\V1\AdminOrderController;
use App\Http\Controllers\Api\V1\AdminProductController;
use App\Http\Controllers\Api\V1\AdminCategoryController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\OrderController;

Route::prefix('v1')->group(function () {

    // AUTHENTICATION
    Route::prefix('auth')->group(function () {

        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:5,1');

        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/profile', [AuthController::class, 'profile']);
        });

    });

    // PRODUCT
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{slug}', [ProductController::class, 'show']);

    // CATEGORY
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{slug}', [CategoryController::class, 'show']);

    // CART, CHECKOUT, DAN ORDER
    Route::middleware('auth:sanctum')->group(function () {

        // CART
        Route::get('/cart', [CartController::class, 'index']);
        Route::post('/cart/items', [CartController::class, 'store']);
        Route::put('/cart/items/{id}', [CartController::class, 'update']);
        Route::delete('/cart/items/{id}', [CartController::class, 'destroy']);
        Route::delete('/cart', [CartController::class, 'clear']);

        // CHECKOUT
        Route::post('/checkout', [OrderController::class, 'checkout']);

        // ORDER
        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{orderNumber}', [OrderController::class, 'show']);

        // PAYMENT
        Route::put('/orders/{orderNumber}/payment-method',[OrderController::class, 'selectPaymentMethod']);

        // CANCEL ORDER
        Route::post('/orders/{orderNumber}/cancel',[OrderController::class, 'cancel']);

        Route::post('/orders/{orderNumber}/payment-proof',[OrderController::class, 'uploadPaymentProof']);

        Route::post('/admin/orders/{orderNumber}/verify-payment',[OrderController::class, 'verifyPayment']);

        Route::post('/admin/orders/{orderNumber}/reject-payment',[OrderController::class, 'rejectPayment']);

        Route::post('/admin/orders/{orderNumber}/ship',[OrderController::class, 'shipOrder']);

        Route::post('/admin/orders/{orderNumber}/deliver',[OrderController::class, 'deliverOrder']);

        Route::get('/orders/{orderNumber}/tracking',[OrderController::class, 'trackOrder']);

        // Read-only Admin Order Management
        Route::get('/admin/orders', [AdminOrderController::class, 'index']);
        Route::get('/admin/orders/{orderNumber}', [AdminOrderController::class, 'show']);

        // Admin Product Management
        Route::get('/admin/products', [AdminProductController::class, 'index']);

        Route::post('/admin/products', [AdminProductController::class, 'store']);

        Route::get('/admin/products/{id}', [AdminProductController::class, 'show']);

        Route::put('/admin/products/{id}', [AdminProductController::class, 'update']);

        Route::post('/admin/products/{id}/deactivate', [AdminProductController::class, 'destroy']);

        // Admin Category Management
        Route::get('/admin/categories', [AdminCategoryController::class, 'index']);
        Route::post('/admin/categories', [AdminCategoryController::class, 'store']);
        Route::put('/admin/categories/{id}', [AdminCategoryController::class, 'update']);
        Route::post('/admin/categories/{id}/deactivate', [AdminCategoryController::class, 'deactivate']);
        Route::delete('/admin/categories/{id}', [AdminCategoryController::class, 'destroy']);

        Route::get('/admin/dashboard', [AdminDashboardController::class, 'index']);

        Route::get('/admin/reports/sales', [AdminReportController::class, 'sales']);

        Route::get('/admin/users', [AdminUserController::class, 'index']);
        
        Route::get('/admin/users/{id}', [AdminUserController::class, 'show']);
    });

});
