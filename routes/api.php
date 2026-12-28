<?php

use App\Http\Controllers\Api\V1\StarController;
use App\Http\Controllers\Api\V1\StarStatusController;
use App\Http\Controllers\Api\V1\TokenController;
use App\Http\Middleware\UseSanctumGuard;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware(UseSanctumGuard::class)->group(function (): void {
    Route::post('tokens', [TokenController::class, 'store'])->middleware('throttle:6,1')->name('tokens.store');

    Route::get('stars', [StarController::class, 'index'])->name('stars.index');
    Route::get('stars/{star:slug}', [StarController::class, 'show'])->name('stars.show');

    // Someone who has just changed their address must still be able to revoke a lost token.
    Route::delete('tokens/current', [TokenController::class, 'destroy'])->middleware('auth:sanctum')->name('tokens.destroy');

    Route::middleware(['auth:sanctum', 'verified'])->group(function (): void {
        Route::middleware('throttle:star-mutations')->group(function (): void {
            Route::post('stars', [StarController::class, 'store'])->name('stars.store');
            Route::put('stars/{star:slug}', [StarController::class, 'update'])->name('stars.update');
            Route::delete('stars/{star:slug}', [StarController::class, 'destroy'])->name('stars.destroy');
            Route::patch('stars/{star:slug}/status', StarStatusController::class)->name('stars.status');
        });
    });
});
