<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureTenantRole
{
    public function __construct(
        private TenantContext $tenantContext,
        private MembershipRepository $memberships,
    ) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string $scope = 'content'): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        $tenant = $this->tenantContext->require();

        if ($user->is_super_admin) {
            return $next($request);
        }

        $role = $this->memberships->roleFor($tenant->id, UserId::fromString($user->id));

        $allowed = match ($scope) {
            'admin' => $role?->canManageTenant() === true,
            'content' => $role?->canManageContent() === true,
            'moderate' => $role?->canModerateComments() === true,
            default => false,
        };

        if (! $allowed) {
            abort(403);
        }

        return $next($request);
    }
}
