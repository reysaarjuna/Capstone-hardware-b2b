<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\CatalogController;
use App\Http\Controllers\Store\ProductDetailController;
use App\Http\Controllers\Store\AuthController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CheckoutController;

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