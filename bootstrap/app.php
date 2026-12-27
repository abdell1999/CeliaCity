<?php

declare(strict_types=1);

use App\Http\Controllers\LegalController;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureTenantRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\SetLocaleMiddleware;
use CeliaCity\Catalog\Domain\Exception\CategoryNotFoundException;
use CeliaCity\Catalog\Domain\Exception\DuplicateSlugException;
use CeliaCity\Catalog\Domain\Exception\InvalidPlaceTransitionException;
use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Community\Domain\Exception\CommentNotFoundException;
use CeliaCity\Community\Domain\Exception\UnauthorizedCommentActionException;
use CeliaCity\Identity\Domain\Exception\MembershipNotFoundException;
use CeliaCity\Identity\Domain\Exception\UserNotFoundException;
use CeliaCity\Media\Domain\Exception\MediaNotFoundException;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Tenancy\Domain\Exception\TenantNotFoundException;
use CeliaCity\Tenancy\Infrastructure\Http\Middleware\ResolveTenantMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: [
            SetLocaleMiddleware::COOKIE_NAME,
            LegalController::CONSENT_COOKIE_NAME,
        ]);

        $middleware->web(append: [
            SetLocaleMiddleware::class,
            SecurityHeadersMiddleware::class,
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'tenant' => ResolveTenantMiddleware::class,
            'tenant.role' => EnsureTenantRole::class,
            'superadmin' => EnsureSuperAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->map(
            TenantNotFoundException::class,
            static fn (TenantNotFoundException $e): NotFoundHttpException => new NotFoundHttpException($e->getMessage(), $e),
        );
        $exceptions->map(
            CategoryNotFoundException::class,
            static fn (CategoryNotFoundException $e): NotFoundHttpException => new NotFoundHttpException($e->getMessage(), $e),
        );
        $exceptions->map(
            PlaceNotFoundException::class,
            static fn (PlaceNotFoundException $e): NotFoundHttpException => new NotFoundHttpException($e->getMessage(), $e),
        );
        $exceptions->map(
            MediaNotFoundException::class,
            static fn (MediaNotFoundException $e): NotFoundHttpException => new NotFoundHttpException($e->getMessage(), $e),
        );
        $exceptions->map(
            CommentNotFoundException::class,
            static fn (CommentNotFoundException $e): NotFoundHttpException => new NotFoundHttpException($e->getMessage(), $e),
        );
        $exceptions->map(
            UserNotFoundException::class,
            static fn (UserNotFoundException $e): NotFoundHttpException => new NotFoundHttpException($e->getMessage(), $e),
        );
        $exceptions->map(
            MembershipNotFoundException::class,
            static fn (MembershipNotFoundException $e): NotFoundHttpException => new NotFoundHttpException($e->getMessage(), $e),
        );
        $exceptions->map(
            UnauthorizedCommentActionException::class,
            static fn (UnauthorizedCommentActionException $e): AccessDeniedHttpException => new AccessDeniedHttpException($e->getMessage(), $e),
        );

        $exceptions->render(static function (
            InvalidValueObjectException|DuplicateSlugException|InvalidPlaceTransitionException $e,
            Request $request,
        ): Response {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => [
                        'domain' => [$e->getMessage()],
                    ],
                ], 422);
            }

            return redirect()
                ->back()
                ->withErrors(['domain' => $e->getMessage()])
                ->withInput();
        });
    })->create();
