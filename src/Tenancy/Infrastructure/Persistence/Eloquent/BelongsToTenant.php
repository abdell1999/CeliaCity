<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent;

use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Database\Eloquent\Model;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(static function (Model $model): void {
            if ($model->getAttribute('tenant_id') === null) {
                $model->setAttribute('tenant_id', app(TenantContext::class)->requireId()->value());
            }
        });
    }
}
