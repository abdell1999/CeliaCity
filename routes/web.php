<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\PlatformHomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Tenant\CategoryShowController;
use App\Http\Controllers\Tenant\CommentController;
use App\Http\Controllers\Tenant\ContactController;
use App\Http\Controllers\Tenant\GuideController;
use App\Http\Controllers\Tenant\PlaceShowController;
use App\Http\Controllers\Tenant\TenantHomeController;
use Illuminate\Support\Facades\Route;

$registerTenantPublicRoutes = static function (): void {
    Route::get('/', TenantHomeController::class)->name('tenant.home');
    Route::get('/guia', GuideController::class)->name('tenant.guide');
    Route::get('/lugares/{slug}', PlaceShowController::class)->name('tenant.places.show');
    Route::get('/categorias/{slug}', CategoryShowController::class)->name('tenant.categories.show');
    Route::get('/contacto', [ContactController::class, 'show'])->name('tenant.contact.show');
    Route::post('/contacto', [ContactController::class, 'send'])
        ->middleware('throttle:contact')
        ->name('tenant.contact.send');

    Route::middleware('auth')->group(static function (): void {
        Route::post('/lugares/{slug}/comentarios', [CommentController::class, 'store'])
            ->middleware('throttle:comments')
            ->name('tenant.comments.store');
        Route::patch('/comentarios/{commentId}', [CommentController::class, 'update'])
            ->middleware('throttle:comments')
            ->name('tenant.comments.update');
        Route::delete('/comentarios/{commentId}', [CommentController::class, 'destroy'])
            ->name('tenant.comments.destroy');
    });
};

$tenancyMode = config('tenancy.mode', 'path');

if ($tenancyMode === 'subdomain') {
    $baseDomain = config('tenancy.base_domain', 'celiacity.localhost');
    $baseDomainString = is_string($baseDomain) ? $baseDomain : 'celiacity.localhost';

    Route::domain('{tenant}.'.$baseDomainString)
        ->middleware('tenant:required')
        ->group($registerTenantPublicRoutes);

    Route::get('/', PlatformHomeController::class)->name('platform.home');
} elseif ($tenancyMode === 'single') {
    Route::middleware('tenant:required')->group($registerTenantPublicRoutes);
} else {
    $pathPrefix = config('tenancy.path_prefix', 't');
    $pathPrefixString = is_string($pathPrefix) ? trim($pathPrefix, '/') : 't';

    Route::get('/', PlatformHomeController::class)->name('platform.home');

    Route::prefix($pathPrefixString.'/{tenant}')
        ->middleware('tenant:required')
        ->group($registerTenantPublicRoutes);
}

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/perfil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/perfil', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
