<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\InternalPageContentController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PageTokenController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'))->name('home');

Route::middleware('guest')->group(function (): void {
    Route::inertia('/register', 'auth/register')->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

    Route::inertia('/login', 'auth/login')->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', fn () => inertia('dashboard'))->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::post('/pages', [PageController::class, 'store'])->name('pages.store');
    Route::get('/pages/tree', [PageController::class, 'tree'])->name('pages.tree');
    Route::post('/pages/{page:uuid}/restore', [PageController::class, 'restore'])->name('pages.restore');
    Route::get('/pages/{page:uuid}', [PageController::class, 'show'])->name('pages.show');
    Route::patch('/pages/{page:uuid}', [PageController::class, 'update'])->name('pages.update');
    Route::post('/pages/{page:uuid}/reorder', [PageController::class, 'reorder'])->name('pages.reorder');
    Route::delete('/pages/{page:uuid}', [PageController::class, 'destroy'])->name('pages.destroy');
    Route::post('/pages/{page:uuid}/token', [PageTokenController::class, 'store'])->name('pages.token');
});

// Service-to-service endpoints (Hocuspocus → Laravel), guarded by shared
// secret inside the controller. Page id is the numeric id.
Route::get('/internal/pages/{page}/ydoc', [InternalPageContentController::class, 'show']);
Route::post('/internal/pages/{page}/content', [InternalPageContentController::class, 'update']);
