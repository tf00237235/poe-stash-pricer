<?php

use App\Http\Controllers\Api\LeagueController;
use App\Http\Controllers\Api\StashImportItemsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Poe\OAuthController;
use App\Http\Controllers\StashImportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::post('/imports', [StashImportController::class, 'store'])->name('imports.store');
Route::post('/imports/{import}/reprice', [StashImportController::class, 'reprice'])->name('imports.reprice');
Route::delete('/imports/{import}', [StashImportController::class, 'destroy'])->name('imports.destroy');

Route::prefix('poe')->name('poe.')->group(function () {
    Route::get('/connect', [OAuthController::class, 'connect'])->name('connect');
    Route::get('/callback', [OAuthController::class, 'callback'])->name('callback');
    Route::get('/stashes', [OAuthController::class, 'stashes'])->name('stashes');
    Route::post('/sync', [OAuthController::class, 'sync'])->name('sync');
});

Route::prefix('api')->name('api.')->group(function () {
    Route::get('/leagues', [LeagueController::class, 'index'])->name('leagues');
    Route::get('/imports/{import}', [StashImportItemsController::class, 'show'])->name('imports.show');
});
