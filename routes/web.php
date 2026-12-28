<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AdminAnnouncementController;
use App\Http\Controllers\Admin\AdminAuditLogController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminCommentController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminEventController;
use App\Http\Controllers\Admin\AdminItineraryController;
use App\Http\Controllers\Admin\AdminMediaController;
use App\Http\Controllers\Admin\AdminMemberController;
use App\Http\Controllers\Admin\AdminPlaceController;
use App\Http\Controllers\Admin\AdminServiceController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\PlatformHomeController;
use App\Http\Controllers\PlatformSitemapController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperAdmin\TenantController as SuperAdminTenantController;
use App\Http\Controllers\Tenant\AnnouncementController;
use App\Http\Controllers\Tenant\CategoryShowController;
use App\Http\Controllers\Tenant\CommentController;
use App\Http\Controllers\Tenant\ContactController;
use App\Http\Controllers\Tenant\EventController;
use App\Http\Controllers\Tenant\GuideController;
use App\Http\Controllers\Tenant\ItineraryController;
use App\Http\Controllers\Tenant\PlaceGpxController;
use App\Http\Controllers\Tenant\PlaceQrController;
use App\Http\Controllers\Tenant\PlaceShowController;
use App\Http\Controllers\Tenant\SearchController;
use App\Http\Controllers\Tenant\ServiceDirectoryController;
use App\Http\Controllers\Tenant\SitemapController;
use App\Http\Controllers\Tenant\TenantHomeController;
use Illuminate\Support\Facades\Route;

$registerTenantRoutes = static function (): void {
    Route::get('/', TenantHomeController::class)->name('tenant.home');
    Route::get('/guia', GuideController::class)->name('tenant.guide');
    Route::get('/rutas', [ItineraryController::class, 'index'])->name('tenant.itineraries.index');
    Route::get('/rutas/{slug}', [ItineraryController::class, 'show'])->name('tenant.itineraries.show');
    Route::get('/rutas/{slug}/gpx', [ItineraryController::class, 'gpx'])->name('tenant.itineraries.gpx');
    Route::get('/avisos', [AnnouncementController::class, 'index'])->name('tenant.announcements.index');
    Route::get('/agenda', [EventController::class, 'index'])->name('tenant.events.index');
    Route::get('/agenda/{slug}/ics', [EventController::class, 'ics'])->name('tenant.events.ics');
    Route::get('/servicios', ServiceDirectoryController::class)->name('tenant.services.index');
    Route::get('/buscar', SearchController::class)->name('tenant.search');
    Route::get('/lugares/{slug}', PlaceShowController::class)->name('tenant.places.show');
    Route::get('/lugares/{slug}/qr', PlaceQrController::class)->name('tenant.places.qr');
    Route::get('/lugares/{slug}/gpx', PlaceGpxController::class)->name('tenant.places.gpx');
    Route::get('/sitemap.xml', SitemapController::class)->name('tenant.sitemap');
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

    Route::prefix('admin')->middleware('tenant.role:content')->group(static function (): void {
        Route::get('/', AdminDashboardController::class)->name('admin.dashboard');

        Route::get('/lugares', [AdminPlaceController::class, 'index'])->name('admin.places.index');
        Route::get('/lugares/crear', [AdminPlaceController::class, 'create'])->name('admin.places.create');
        Route::post('/lugares', [AdminPlaceController::class, 'store'])->name('admin.places.store');
        Route::get('/lugares/{placeId}/editar', [AdminPlaceController::class, 'edit'])->name('admin.places.edit');
        Route::put('/lugares/{placeId}', [AdminPlaceController::class, 'update'])->name('admin.places.update');
        Route::patch('/lugares/{placeId}/estado', [AdminPlaceController::class, 'updateStatus'])->name('admin.places.update-status');
        Route::delete('/lugares/{placeId}', [AdminPlaceController::class, 'destroy'])->name('admin.places.destroy');

        Route::get('/categorias', [AdminCategoryController::class, 'index'])->name('admin.categories.index');
        Route::post('/categorias', [AdminCategoryController::class, 'store'])->name('admin.categories.store');
        Route::put('/categorias/{categoryId}', [AdminCategoryController::class, 'update'])->name('admin.categories.update');
        Route::delete('/categorias/{categoryId}', [AdminCategoryController::class, 'destroy'])->name('admin.categories.destroy');

        Route::get('/rutas', [AdminItineraryController::class, 'index'])->name('admin.itineraries.index');
        Route::post('/rutas', [AdminItineraryController::class, 'store'])->name('admin.itineraries.store');
        Route::put('/rutas/{itineraryId}', [AdminItineraryController::class, 'update'])->name('admin.itineraries.update');
        Route::delete('/rutas/{itineraryId}', [AdminItineraryController::class, 'destroy'])->name('admin.itineraries.destroy');

        Route::get('/avisos', [AdminAnnouncementController::class, 'index'])->name('admin.announcements.index');
        Route::post('/avisos', [AdminAnnouncementController::class, 'store'])->name('admin.announcements.store');
        Route::put('/avisos/{id}', [AdminAnnouncementController::class, 'update'])->name('admin.announcements.update');
        Route::delete('/avisos/{id}', [AdminAnnouncementController::class, 'destroy'])->name('admin.announcements.destroy');

        Route::get('/agenda', [AdminEventController::class, 'index'])->name('admin.events.index');
        Route::post('/agenda', [AdminEventController::class, 'store'])->name('admin.events.store');
        Route::put('/agenda/{id}', [AdminEventController::class, 'update'])->name('admin.events.update');
        Route::delete('/agenda/{id}', [AdminEventController::class, 'destroy'])->name('admin.events.destroy');

        Route::get('/servicios', [AdminServiceController::class, 'index'])->name('admin.services.index');
        Route::post('/servicios', [AdminServiceController::class, 'store'])->name('admin.services.store');
        Route::put('/servicios/{id}', [AdminServiceController::class, 'update'])->name('admin.services.update');
        Route::delete('/servicios/{id}', [AdminServiceController::class, 'destroy'])->name('admin.services.destroy');

        Route::get('/recursos', [AdminMediaController::class, 'index'])->name('admin.media.index');
        Route::post('/recursos', [AdminMediaController::class, 'store'])
            ->middleware('throttle:uploads')
            ->name('admin.media.store');
        Route::put('/recursos/orden', [AdminMediaController::class, 'reorder'])->name('admin.media.reorder');
        Route::patch('/recursos/{mediaId}/lugar', [AdminMediaController::class, 'attach'])->name('admin.media.attach');
        Route::delete('/recursos/{mediaId}', [AdminMediaController::class, 'destroy'])->name('admin.media.destroy');

        Route::get('/comentarios', [AdminCommentController::class, 'index'])->name('admin.comments.index');
        Route::patch('/comentarios/{commentId}/moderar', [AdminCommentController::class, 'moderate'])->name('admin.comments.moderate');
        Route::delete('/comentarios/{commentId}', [AdminCommentController::class, 'destroy'])->name('admin.comments.destroy');

        Route::middleware('tenant.role:admin')->group(static function (): void {
            Route::get('/ajustes', [AdminSettingsController::class, 'edit'])->name('admin.settings.edit');
            Route::put('/ajustes', [AdminSettingsController::class, 'update'])->name('admin.settings.update');

            Route::get('/miembros', [AdminMemberController::class, 'index'])->name('admin.members.index');
            Route::post('/miembros', [AdminMemberController::class, 'store'])->name('admin.members.store');
            Route::delete('/miembros/{userId}', [AdminMemberController::class, 'destroy'])->name('admin.members.destroy');

            Route::get('/actividad', [AdminAuditLogController::class, 'index'])->name('admin.audit.index');
        });
    });
};

$tenancyMode = config('tenancy.mode', 'path');

if ($tenancyMode === 'subdomain') {
    $baseDomain = config('tenancy.base_domain', 'celiacity.localhost');
    $baseDomainString = is_string($baseDomain) ? $baseDomain : 'celiacity.localhost';

    Route::domain('{tenant}.'.$baseDomainString)
        ->middleware('tenant:required')
        ->group($registerTenantRoutes);

    Route::get('/', PlatformHomeController::class)->name('platform.home');
    Route::get('/sitemap.xml', [PlatformSitemapController::class, 'sitemap'])->name('platform.sitemap');
    Route::get('/robots.txt', [PlatformSitemapController::class, 'robots'])->name('platform.robots');
} elseif ($tenancyMode === 'single') {
    Route::middleware('tenant:required')->group($registerTenantRoutes);
} else {
    $pathPrefix = config('tenancy.path_prefix', 't');
    $pathPrefixString = is_string($pathPrefix) ? trim($pathPrefix, '/') : 't';

    Route::get('/', PlatformHomeController::class)->name('platform.home');
    Route::get('/sitemap.xml', [PlatformSitemapController::class, 'sitemap'])->name('platform.sitemap');
    Route::get('/robots.txt', [PlatformSitemapController::class, 'robots'])->name('platform.robots');

    Route::prefix($pathPrefixString.'/{tenant}')
        ->middleware('tenant:required')
        ->group($registerTenantRoutes);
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

Route::prefix('legal')->group(static function (): void {
    Route::get('/aviso-legal', [LegalController::class, 'notice'])->name('legal.notice');
    Route::get('/privacidad', [LegalController::class, 'privacy'])->name('legal.privacy');
    Route::get('/cookies', [LegalController::class, 'cookies'])->name('legal.cookies');
});

Route::prefix('superadmin')
    ->middleware(['auth', 'superadmin'])
    ->group(static function (): void {
        Route::get('/municipios', [SuperAdminTenantController::class, 'index'])->name('superadmin.tenants.index');
        Route::post('/municipios', [SuperAdminTenantController::class, 'store'])->name('superadmin.tenants.store');
        Route::patch('/municipios/{tenantId}', [SuperAdminTenantController::class, 'update'])->name('superadmin.tenants.update');
    });
