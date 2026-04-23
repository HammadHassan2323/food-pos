<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\AdminProductController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DealController;
use App\Http\Controllers\DiningTableController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/pos', [ProductController::class, 'index'])->name('pos.index');
    Route::get('/orders/recent', [ProductController::class, 'recentOrders'])->name('orders.recent');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::put('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
    Route::post('/orders/{order}/serve', [OrderController::class, 'serve'])->name('orders.serve');
    Route::post('/orders/{order}/pay', [OrderController::class, 'pay'])->name('orders.pay');
    Route::post('/orders/scan/{code}', [OrderController::class, 'scan'])->name('orders.scan');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::post('/products/batch', [AdminProductController::class, 'batchDestroy'])->name('products.batchDestroy');
    Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [AdminProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');
    Route::post('/categories', [CategoryController::class, 'store'])->name('admin.categories.store');
    Route::post('/deals/batch', [DealController::class, 'batchDestroy'])->name('deals.batchDestroy');
    Route::post('/deals', [DealController::class, 'store'])->name('deals.store');
    Route::put('/deals/{deal}', [DealController::class, 'update'])->name('deals.update');
    Route::delete('/deals/{deal}', [DealController::class, 'destroy'])->name('deals.destroy');
    Route::post('/users/batch', [UserManagementController::class, 'batchDestroy'])->name('users.batchDestroy');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    Route::post('/categories', [CategoryController::class, 'store'])->name('admin.categories.store');
    Route::post('/tables/batch', [DiningTableController::class, 'batchDestroy'])->name('tables.batchDestroy');
    Route::post('/tables', [DiningTableController::class, 'store'])->name('tables.store');
    Route::put('/tables/{table}', [DiningTableController::class, 'update'])->name('tables.update');
    Route::delete('/tables/{table}', [DiningTableController::class, 'destroy'])->name('tables.destroy');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
});
