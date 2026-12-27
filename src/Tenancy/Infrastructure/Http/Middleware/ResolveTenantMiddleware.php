<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Http\Middleware;

use CeliaCity\Tenancy\Domain\TenantResolutionInput;
use CeliaCity\Tenancy\Domain\TenantResolver;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class ResolveTenantMiddleware
{
    public function __construct(
        private TenantResolver $resolver,
        private TenantContext $context,
    ) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string $requirement = 'required'): Response
    {
        $this->context->clear();

        $tenant = $this->resolver->resolve(
            new TenantResolutionInput(
                host: $request->getHost(),
                path: $request->getPathInfo(),
            ),
        );

        if ($tenant === null && $requirement === 'required') {
            abort(404);
        }

        if ($tenant !== null) {
            $this->context->set($tenant);
        }

        try {
            return $next($request);
        } finally {
            $this->context->clear();
        }
    }
}
