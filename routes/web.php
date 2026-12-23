<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\CatalogController;
use App\Http\Controllers\Store\ProductDetailController;
use App\Http\Controllers\Store\AuthController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\AdminDashboardController;
use App\Http\Controllers\Store\AdminProductController;
use App\Http\Controllers\Store\AdminCategoryController;
use App\Http\Controllers\Store\AdminOrderController;
use App\Http\Controllers\Store\AdminReportController;
use App\Http\Controllers\Store\CustomerOrderController;

Route::get('/', [HomeController::class, 'index'])
    ->name('store.home');

Route::get('/produk', [CatalogController::class, 'index'])
    ->name('store.catalog');

Route::get('/produk/{slug}', [ProductDetailController::class, 'show'])
    ->name('store.product.detail');

// AUTENTIKASI PELANGGAN
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('store.login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('store.login.submit');

    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('store.register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('store.register.submit');
});

Route::middleware('customer.auth')->group(function () {

    // AKUN PELANGGAN
    Route::get('/akun', [AuthController::class, 'profile'])
        ->name('store.account');

    Route::get('/pesanan', [CustomerOrderController::class, 'index'])
        ->name('store.orders.index');

    Route::get('/pesanan/{orderNumber}', [CustomerOrderController::class, 'show'])
        ->where('orderNumber', '[A-Za-z0-9-]+')
        ->name('store.orders.show');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('store.logout');

    // KERANJANG BELANJA
    Route::get('/keranjang', [CartController::class, 'index'])
        ->name('store.cart');

    Route::post('/keranjang/items', [CartController::class, 'add'])
        ->name('store.cart.add');

    Route::put('/keranjang/items/{id}', [CartController::class, 'update'])
        ->name('store.cart.update');

    Route::delete('/keranjang/items/{id}', [CartController::class, 'remove'])
        ->name('store.cart.remove');

    Route::delete('/keranjang', [CartController::class, 'clear'])
        ->name('store.cart.clear');
    
        // CHECKOUT
    Route::get('/checkout', [CheckoutController::class, 'index'])
        ->name('store.checkout');

    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->name('store.checkout.store');
});

Route::middleware(['customer.auth', 'admin.auth'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/dashboard/data', [AdminDashboardController::class, 'data'])
            ->name('dashboard.data');

        Route::get('/products', [AdminProductController::class, 'index'])
            ->name('products.index');

        Route::get('/products/data', [AdminProductController::class, 'data'])
            ->name('products.data');

        Route::post('/products', [AdminProductController::class, 'store'])
            ->name('products.store');

        Route::put('/products/{id}', [AdminProductController::class, 'update'])
            ->whereNumber('id')
            ->name('products.update');

        Route::post('/products/{id}/deactivate', [AdminProductController::class, 'deactivate'])
            ->whereNumber('id')
            ->name('products.deactivate');

        Route::get('/categories', [AdminCategoryController::class, 'index'])
            ->name('categories.index');

        Route::get('/orders', [AdminOrderController::class, 'index'])
            ->name('orders.index');

        Route::get('/orders/data', [AdminOrderController::class, 'data'])
            ->name('orders.data');

        Route::get('/orders/{orderNumber}/data', [AdminOrderController::class, 'show'])
            ->where('orderNumber', '[A-Za-z0-9-]+')
            ->name('orders.show');

        Route::get('/reports', [AdminReportController::class, 'index'])
            ->name('reports.index');

        Route::get('/reports/data', [AdminReportController::class, 'data'])
            ->name('reports.data');

        Route::get('/categories/data', [AdminCategoryController::class, 'data'])
            ->name('categories.data');

        Route::post('/categories', [AdminCategoryController::class, 'store'])
            ->name('categories.store');

        Route::put('/categories/{id}', [AdminCategoryController::class, 'update'])
            ->whereNumber('id')
            ->name('categories.update');

        Route::post('/categories/{id}/deactivate', [AdminCategoryController::class, 'deactivate'])
            ->whereNumber('id')
            ->name('categories.deactivate');

        Route::post('/categories/{id}/delete', [AdminCategoryController::class, 'destroy'])
            ->whereNumber('id')
            ->name('categories.destroy');
    });