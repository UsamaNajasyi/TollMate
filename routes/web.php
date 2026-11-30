<?php

use App\Http\Controllers\Admin\DataController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RouteSearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RouteSearchController::class, 'index'])->name('home');
Route::post('/calculate', [RouteSearchController::class, 'calculate'])->name('routes.calculate');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/history/{searchHistory}', [DashboardController::class, 'showHistory'])->name('history.show');
    Route::delete('/history/{searchHistory}', [DashboardController::class, 'destroyHistory'])->name('history.destroy');
});

Route::middleware(['auth', 'admin'])->prefix('/admin')->name('admin.')->group(function (): void {
    Route::get('/', [DataController::class, 'overview'])->name('overview');
    Route::get('/{resource}/create', [DataController::class, 'create'])->name('create');
    Route::get('/{resource}/{record}/edit', [DataController::class, 'edit'])->name('edit');
    Route::get('/{resource}', [DataController::class, 'index'])->name('index');
    Route::post('/{resource}', [DataController::class, 'store'])->name('store');
    Route::put('/{resource}/{record}', [DataController::class, 'update'])->name('update');
    Route::delete('/{resource}/{record}', [DataController::class, 'destroy'])->name('destroy');
});
