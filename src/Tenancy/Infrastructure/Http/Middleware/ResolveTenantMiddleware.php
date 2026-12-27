<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Http\Middleware;

use CeliaCity\Tenancy\Domain\TenantResolutionInput;
use CeliaCity\Tenancy\Domain\TenantResolver;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteUrlGenerator;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\URL;
use ReflectionProperty;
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

        $previousDefaults = URL::getDefaultParameters();
        $updatedDefaults = false;

        if ($tenant !== null) {
            $this->context->set($tenant);

            $mode = config('tenancy.mode', 'path');
            if ($mode === 'path' || $mode === 'subdomain') {
                URL::defaults(['tenant' => $tenant->slug->value()]);
                $updatedDefaults = true;
            }
        }

        try {
            return $next($request);
        } finally {
            $this->context->clear();

            if ($updatedDefaults) {
                $this->restoreUrlDefaults($previousDefaults);
            }
        }
    }

    /** @param array<string, mixed> $previousDefaults */
    private function restoreUrlDefaults(array $previousDefaults): void
    {
        $urlGenerator = URL::getFacadeRoot();

        if (! $urlGenerator instanceof UrlGenerator) {
            URL::defaults($previousDefaults);

            return;
        }

        $property = new ReflectionProperty($urlGenerator, 'routeGenerator');
        $routeGenerator = $property->getValue($urlGenerator);

        if ($routeGenerator instanceof RouteUrlGenerator) {
            $routeGenerator->defaultParameters = $previousDefaults;
        }
    }
}
