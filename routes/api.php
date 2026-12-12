<?php

use App\Http\Controllers\Api\V1\DirectoryController;
use Illuminate\Support\Facades\Route;

// Read-only public directory data for automations (n8n) and the future app.
// A token from Admin › API tokens is required; no contact details are served.
Route::prefix('v1')
    ->middleware(['throttle:120,1', 'auth:sanctum', 'api.read', 'throttle:api-v1'])
    ->name('api.v1.')
    ->group(function () {
        Route::get('/categories', [DirectoryController::class, 'categories'])->name('categories');
        Route::get('/regions', [DirectoryController::class, 'regions'])->name('regions');
        Route::get('/coverage', [DirectoryController::class, 'coverage'])->name('coverage');
    });
