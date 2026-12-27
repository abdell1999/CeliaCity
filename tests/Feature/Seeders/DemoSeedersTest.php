<?php

declare(strict_types=1);

use App\Models\User;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Catalog\Infrastructure\Persistence\Eloquent\CategoryModel;
use CeliaCity\Catalog\Infrastructure\Persistence\Eloquent\PlaceModel;
use CeliaCity\Community\Infrastructure\Persistence\Eloquent\CommentModel;
use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\TenantRole;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Identity\Infrastructure\Persistence\Eloquent\TenantMembershipModel;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\TenantModel;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\TenantScope;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUsersSeeder;

it('seeds Purullena and Macael idempotently with expected counts and theme config', function (): void {
    $this->seed(DatabaseSeeder::class);

    $snapshot = [
        'users' => User::query()->count(),
        'tenants' => TenantModel::query()->count(),
        'categories' => CategoryModel::query()->withoutGlobalScope(TenantScope::class)->count(),
        'places' => PlaceModel::query()->withoutGlobalScope(TenantScope::class)->count(),
        'memberships' => TenantMembershipModel::query()->count(),
        'comments' => CommentModel::query()->withoutGlobalScope(TenantScope::class)->count(),
    ];

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe($snapshot['users'])->toBe(5)
        ->and(TenantModel::query()->count())->toBe($snapshot['tenants'])->toBe(2)
        ->and(CategoryModel::query()->withoutGlobalScope(TenantScope::class)->count())->toBe($snapshot['categories'])->toBe(8)
        ->and(PlaceModel::query()->withoutGlobalScope(TenantScope::class)->count())->toBe($snapshot['places'])
        ->and(TenantMembershipModel::query()->count())->toBe($snapshot['memberships'])->toBe(5)
        ->and(CommentModel::query()->withoutGlobalScope(TenantScope::class)->count())->toBe($snapshot['comments'])->toBe(4);

    /** @var TenantRepository $tenants */
    $tenants = app(TenantRepository::class);
    /** @var CategoryRepository $categories */
    $categories = app(CategoryRepository::class);
    /** @var PlaceRepository $places */
    $places = app(PlaceRepository::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    $macael = $tenants->findActiveBySlug(Slug::fromString('macael'));

    expect($purullena)->not->toBeNull()
        ->and($purullena?->status)->toBe(TenantStatus::Active)
        ->and($purullena?->theme)->toBe(ThemeKey::Patrimonio)
        ->and($macael)->not->toBeNull()
        ->and($macael?->status)->toBe(TenantStatus::Active)
        ->and($macael?->theme)->toBe(ThemeKey::Atlas);

    foreach ([$purullena, $macael] as $tenant) {
        assert($tenant !== null);

        $tenantCategories = $categories->listForTenant($tenant->id);
        $publishedPlaces = $places->listForTenant($tenant->id, status: PlaceStatus::Published);

        expect(count($tenantCategories))->toBeGreaterThanOrEqual(4)
            ->and(count($publishedPlaces))->toBeGreaterThanOrEqual(15)
            ->and($tenant->settings->featuredPlaceIds)->not->toBeEmpty();

        foreach ($tenant->settings->featuredPlaceIds as $featuredId) {
            $belongsToTenant = PlaceModel::query()
                ->withoutGlobalScope(TenantScope::class)
                ->where('id', $featuredId)
                ->where('tenant_id', $tenant->id->value())
                ->exists();

            expect($belongsToTenant)->toBeTrue();
        }
    }

    expect($places->findBySlug($purullena->id, Slug::fromString('teatro-municipal')))->not->toBeNull()
        ->and($places->findBySlug($purullena->id, Slug::fromString('brothers-cafe-bar-pub')))->not->toBeNull()
        ->and($places->findBySlug($purullena->id, Slug::fromString('treatro-municipal')))->toBeNull()
        ->and($places->findBySlug($purullena->id, Slug::fromString('brothers-cafe-bar-public')))->toBeNull();
});

it('contains no personal emails, mobile phones, or legacy placeholder copy', function (): void {
    $this->seed(DatabaseSeeder::class);

    $personalEmails = User::query()
        ->where('email', 'like', '%gmail.com%')
        ->orWhere('email', 'not like', '%.example')
        ->count();

    expect($personalEmails)->toBe(0);

    $phones = PlaceModel::query()
        ->withoutGlobalScope(TenantScope::class)
        ->whereNotNull('phone')
        ->pluck('phone')
        ->all();

    foreach ($phones as $phone) {
        expect($phone)->toBeString();
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
        expect($digits)->not->toMatch('/^[67]/');
    }

    $tenants = TenantModel::query()->get();
    foreach ($tenants as $tenant) {
        $encoded = json_encode($tenant->settings, JSON_UNESCAPED_UNICODE) ?: '';
        expect($encoded)->not->toContain('El Cid')
            ->and($encoded)->not->toContain('Cantar');
    }

    $purullenaCuesta = PlaceModel::query()
        ->withoutGlobalScope(TenantScope::class)
        ->where('slug', 'cuesta-del-negro')
        ->first();

    expect($purullenaCuesta)->not->toBeNull()
        ->and($purullenaCuesta?->description_html)->not->toContain('Cueta del Negro');
});

it('isolates memberships and roles across tenants', function (): void {
    $this->seed(DatabaseSeeder::class);

    /** @var TenantRepository $tenants */
    $tenants = app(TenantRepository::class);
    /** @var MembershipRepository $memberships */
    $memberships = app(MembershipRepository::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    $macael = $tenants->findActiveBySlug(Slug::fromString('macael'));

    assert($purullena !== null && $macael !== null);

    $superAdmin = User::query()->where('email', DemoUsersSeeder::SUPER_ADMIN_EMAIL)->firstOrFail();
    $purullenaAdmin = User::query()->where('email', DemoUsersSeeder::PURULLENA_ADMIN_EMAIL)->firstOrFail();
    $macaelAdmin = User::query()->where('email', DemoUsersSeeder::MACAEL_ADMIN_EMAIL)->firstOrFail();
    $macaelEditor = User::query()->where('email', DemoUsersSeeder::MACAEL_EDITOR_EMAIL)->firstOrFail();
    $visitor = User::query()->where('email', DemoUsersSeeder::VISITOR_EMAIL)->firstOrFail();

    expect($superAdmin->is_super_admin)->toBeTrue()
        ->and($purullenaAdmin->is_super_admin)->toBeFalse()
        ->and($macaelAdmin->is_super_admin)->toBeFalse()
        ->and($macaelEditor->is_super_admin)->toBeFalse()
        ->and($visitor->is_super_admin)->toBeFalse();

    expect($memberships->roleFor($purullena->id, UserId::fromString($purullenaAdmin->id)))->toBe(TenantRole::TenantAdmin)
        ->and($memberships->roleFor($macael->id, UserId::fromString($purullenaAdmin->id)))->toBeNull()
        ->and($memberships->roleFor($macael->id, UserId::fromString($macaelAdmin->id)))->toBe(TenantRole::TenantAdmin)
        ->and($memberships->roleFor($purullena->id, UserId::fromString($macaelAdmin->id)))->toBeNull()
        ->and($memberships->roleFor($macael->id, UserId::fromString($macaelEditor->id)))->toBe(TenantRole::Editor)
        ->and($memberships->roleFor($purullena->id, UserId::fromString($macaelEditor->id)))->toBeNull()
        ->and($memberships->roleFor($purullena->id, UserId::fromString($visitor->id)))->toBe(TenantRole::Member)
        ->and($memberships->roleFor($macael->id, UserId::fromString($visitor->id)))->toBe(TenantRole::Member);
});
