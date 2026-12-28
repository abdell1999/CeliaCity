<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\CategoryApiController;
use App\Http\Controllers\Api\V1\CivicApiController;
use App\Http\Controllers\Api\V1\ItineraryApiController;
use App\Http\Controllers\Api\V1\OpenApiController;
use App\Http\Controllers\Api\V1\PlaceApiController;
use App\Http\Controllers\Api\V1\TenantApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware('throttle:api')
    ->group(static function (): void {
        Route::get('/openapi.json', OpenApiController::class)->name('api.v1.openapi');
        Route::get('/tenants', [TenantApiController::class, 'index'])->name('api.v1.tenants.index');
        Route::get('/tenants/{tenant}/categories', [CategoryApiController::class, 'index'])->name('api.v1.categories.index');
        Route::get('/tenants/{tenant}/places', [PlaceApiController::class, 'index'])->name('api.v1.places.index');
        Route::get('/tenants/{tenant}/places/{slug}', [PlaceApiController::class, 'show'])->name('api.v1.places.show');
        Route::get('/tenants/{tenant}/itineraries', [ItineraryApiController::class, 'index'])->name('api.v1.itineraries.index');
        Route::get('/tenants/{tenant}/itineraries/{slug}', [ItineraryApiController::class, 'show'])->name('api.v1.itineraries.show');
        Route::get('/tenants/{tenant}/announcements', [CivicApiController::class, 'announcements'])->name('api.v1.announcements.index');
        Route::get('/tenants/{tenant}/events', [CivicApiController::class, 'events'])->name('api.v1.events.index');
    });
