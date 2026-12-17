<?php

use App\Modules\Auth\Http\Controllers\ApiAuthController;
use App\Modules\Auth\Http\Controllers\ApiClientController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rute Publik (Tanpa Token)
Route::post('/login', [ApiAuthController::class, 'login'])->name('api.login');
Route::post('/register', [ApiAuthController::class, 'register'])->name('api.register');
Route::post('/clients', [ApiClientController::class, 'store'])->name('api.clients.store');

// Rute Terproteksi Token (Bearer Token)
Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', function (Request $request) {
        return response()->json([
            'status' => 'success',
            'data' => $request->user()->load('customerProfile', 'client'),
        ]);
    });

    Route::post('/logout', [ApiAuthController::class, 'logout'])->name('api.logout');

    Route::apiResource('clients', ApiClientController::class)
        ->except('store')
        ->names('api.clients');
});
