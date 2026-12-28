<?php

use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\Dashboard\StarController;
use App\Http\Controllers\Dashboard\StarHistoryController;
use App\Http\Controllers\Dashboard\StarScheduleController;
use App\Http\Controllers\Dashboard\StarStatusController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecoveryCodeController;
use App\Http\Controllers\SearchEngineController;
use App\Http\Controllers\StarPortraitController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Middleware\KeepSessionUnchanged;
use App\Http\Middleware\UseSanctumGuard;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogueController::class, 'index'])->name('home');
Route::get('/stars/{star:slug}/portrait', StarPortraitController::class)
    ->middleware([KeepSessionUnchanged::class, UseSanctumGuard::class])
    ->name('stars.portrait');
Route::get('/stars/{star:slug}', [CatalogueController::class, 'show'])->name('stars.show');
Route::get('/robots.txt', [SearchEngineController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SearchEngineController::class, 'sitemap'])
    ->middleware('throttle:sitemap')
    ->name('sitemap');
Route::put('/language', LanguageController::class)->name('language');

Route::middleware(['auth', 'verified'])->prefix('dashboard')->group(function (): void {
    Route::get('/', [StarController::class, 'index'])->name('dashboard');

    Route::name('dashboard.stars.')->prefix('stars')->group(function (): void {
        Route::get('create', [StarController::class, 'create'])->name('create');
        Route::get('{star:slug}', [StarController::class, 'edit'])->name('edit');
        Route::get('{star:slug}/history', [StarHistoryController::class, 'index'])->name('history.index');
        Route::get('{star:slug}/history/{activity}', [StarHistoryController::class, 'show'])
            ->whereNumber('activity')
            ->scopeBindings()
            ->name('history.show');
        Route::middleware('throttle:star-mutations')->group(function (): void {
            Route::post('/', [StarController::class, 'store'])->name('store');
            Route::put('{star:slug}', [StarController::class, 'update'])->name('update');
            Route::delete('{star:slug}', [StarController::class, 'destroy'])->name('destroy');
            Route::patch('{star:slug}/status', StarStatusController::class)->name('status');
            Route::put('{star:slug}/schedule', [StarScheduleController::class, 'update'])->name('schedule.update');
            Route::delete('{star:slug}/schedule', [StarScheduleController::class, 'destroy'])->name('schedule.destroy');
        });
    });
});

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('block-in-demo')->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('block-in-demo')->name('profile.destroy');
    Route::delete('/profile/tokens/{token}', [ApiTokenController::class, 'destroy'])
        ->whereNumber('token')
        ->middleware(['block-in-demo', 'throttle:token-revocations'])
        ->name('profile.tokens.destroy');

    Route::middleware('block-in-demo')->prefix('profile/two-factor')->name('profile.two-factor.')->group(function (): void {
        Route::post('/', [TwoFactorController::class, 'store'])->name('store');
        Route::put('/', [TwoFactorController::class, 'update'])->name('update');
        Route::delete('/', [TwoFactorController::class, 'destroy'])->name('destroy');
        Route::delete('setup', [TwoFactorController::class, 'cancel'])->name('cancel');
        Route::post('recovery-codes', [RecoveryCodeController::class, 'store'])->name('recovery-codes');
    });
});

require __DIR__.'/auth.php';

// Unknown addresses go through the web middleware, so that the error page has its language and its menu.
Route::fallback(fn () => abort(404))->where('fallbackPlaceholder', '(?!api/).*');
