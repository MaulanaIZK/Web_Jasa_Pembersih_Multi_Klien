<?php

use App\Modules\Ordering\Http\Controllers\OrderController;
use App\Support\Routing\PortalRoutes;
use Illuminate\Support\Facades\Route;

PortalRoutes::client(function (): void {
    Route::middleware('role:client')->group(function (): void {
        Route::get('/orders', [OrderController::class, 'clientIndex'])->name('orders.index');
        Route::get('/orders/{clientOrder}', [OrderController::class, 'clientShow'])->name('orders.show');
        Route::patch('/orders/{clientOrder}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
    });
});
