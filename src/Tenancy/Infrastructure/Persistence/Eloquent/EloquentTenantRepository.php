<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;

final class EloquentTenantRepository implements TenantRepository
{
    public function findById(TenantId $id): ?Tenant
    {
        $model = TenantModel::query()->whereKey($id->value())->first();

        return $model instanceof TenantModel ? $this->toDomain($model) : null;
    }

    public function findBySlug(Slug $slug): ?Tenant
    {
        $model = TenantModel::query()
            ->where('slug', $slug->value())
            ->first();

        return $model instanceof TenantModel ? $this->toDomain($model) : null;
    }

    public function findActiveBySlug(Slug $slug): ?Tenant
    {
        $model = TenantModel::query()
            ->where('slug', $slug->value())
            ->where('status', TenantStatus::Active->value)
            ->first();

        return $model instanceof TenantModel ? $this->toDomain($model) : null;
    }

    public function findActiveByCustomDomain(string $domain): ?Tenant
    {
        $normalized = strtolower(trim($domain));

        if ($normalized === '') {
            return null;
        }

        $model = TenantModel::query()
            ->where('custom_domain', $normalized)
            ->where('status', TenantStatus::Active->value)
            ->first();

        return $model instanceof TenantModel ? $this->toDomain($model) : null;
    }

    /** @return list<Tenant> */
    public function all(): array
    {
        /** @var list<Tenant> $tenants */
        $tenants = TenantModel::query()
            ->orderBy('name')
            ->get()
            ->map(fn (TenantModel $model): Tenant => $this->toDomain($model))
            ->values()
            ->all();

        return $tenants;
    }

    /** @return list<Tenant> */
    public function allActive(): array
    {
        /** @var list<Tenant> $tenants */
        $tenants = TenantModel::query()
            ->where('status', TenantStatus::Active->value)
            ->orderBy('name')
            ->get()
            ->map(fn (TenantModel $model): Tenant => $this->toDomain($model))
            ->values()
            ->all();

        return $tenants;
    }

    public function save(Tenant $tenant): void
    {
        $customDomain = $tenant->customDomain !== null
            ? strtolower(trim($tenant->customDomain))
            : null;

        TenantModel::query()->updateOrCreate(
            ['id' => $tenant->id->value()],
            [
                'slug' => $tenant->slug->value(),
                'custom_domain' => $customDomain === '' ? null : $customDomain,
                'name' => $tenant->name,
                'tagline' => $tenant->tagline,
                'status' => $tenant->status->value,
                'theme' => $tenant->theme->value,
                'settings' => $tenant->settings->toArray(),
            ],
        );
    }

    private function toDomain(TenantModel $model): Tenant
    {
        return new Tenant(
            id: TenantId::fromString($model->id),
            slug: Slug::fromString($model->slug),
            customDomain: $model->custom_domain,
            name: $model->name,
            tagline: $model->tagline,
            status: TenantStatus::from($model->status),
            theme: ThemeKey::from($model->theme),
            settings: TenantSettings::fromArray($model->settings),
        );
    }
}
