<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function insertSchemaTenant(string $slug): string
{
    $id = Str::uuid7()->toString();

    DB::table('tenants')->insert([
        'id' => $id,
        'slug' => $slug,
        'name' => ucfirst($slug),
        'status' => 'active',
        'theme' => 'editorial',
        'settings' => json_encode(['contactEmail' => "info@{$slug}.example"], JSON_THROW_ON_ERROR),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $id;
}

it('creates all v2 PostgreSQL schema tables with expected driver', function (): void {
    expect(DB::getDriverName())->toBe('pgsql');

    foreach ([
        'tenants',
        'users',
        'sessions',
        'tenant_memberships',
        'categories',
        'places',
        'category_place',
        'media_assets',
        'comments',
        'contact_messages',
    ] as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Expected table [{$table}] to exist.");
    }
});

it('creates users with UUID v7 primary keys and blocks mass-assigning is_super_admin and id', function (): void {
    $forcedId = '01950f4c-8d12-7b22-a3e1-999999999999';

    $user = User::create([
        'id' => $forcedId,
        'name' => 'Editor Demo',
        'email' => 'editor@celiacity.example',
        'password' => 'secret-password',
        'avatar_path' => 'avatars/editor.webp',
        'is_super_admin' => true,
    ]);

    $fresh = $user->fresh();

    expect(Str::isUuid($user->id))->toBeTrue()
        ->and(substr($user->id, 14, 1))->toBe('7')
        ->and($user->id)->not->toBe($forcedId)
        ->and($user->is_super_admin)->toBeFalsy()
        ->and($fresh)->not->toBeNull()
        ->and($fresh?->is_super_admin)->toBeFalse()
        ->and($fresh?->avatar_path)->toBe('avatars/editor.webp');
});

it('supports User factory with UUID v7 keys', function (): void {
    $user = User::factory()->create();

    expect(Str::isUuid($user->id))->toBeTrue()
        ->and(substr($user->id, 14, 1))->toBe('7')
        ->and($user->is_super_admin)->toBeFalse();
});

it('enforces PostgreSQL CHECK constraint on comments.rating between 1 and 5', function (int $invalidRating): void {
    $tenantId = insertSchemaTenant('macael');
    $placeId = Str::uuid7()->toString();
    $user = User::factory()->create();

    DB::table('places')->insert([
        'id' => $placeId,
        'tenant_id' => $tenantId,
        'slug' => 'mirador-marmol',
        'name' => 'Mirador del Mármol',
        'summary' => 'Resumen',
        'description_html' => '<p>Descripción</p>',
        'latitude' => 37.3327000,
        'longitude' => -2.3047000,
        'status' => 'published',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => DB::transaction(fn () => DB::table('comments')->insert([
        'id' => Str::uuid7()->toString(),
        'tenant_id' => $tenantId,
        'place_id' => $placeId,
        'user_id' => $user->id,
        'rating' => $invalidRating,
        'body' => 'Rating inválido',
        'status' => 'pending',
        'created_at' => now(),
        'updated_at' => now(),
    ])))->toThrow(QueryException::class);
})->with([
    'rating 0' => [0],
    'rating 6' => [6],
]);

it('accepts valid comment ratings from 1 to 5', function (int $validRating): void {
    $tenantId = insertSchemaTenant('purullena');
    $placeId = Str::uuid7()->toString();
    $user = User::factory()->create();

    DB::table('places')->insert([
        'id' => $placeId,
        'tenant_id' => $tenantId,
        'slug' => 'cuevas-alcazaba',
        'name' => 'Cuevas de la Alcazaba',
        'summary' => 'Resumen',
        'description_html' => '<p>Descripción</p>',
        'latitude' => 37.3221000,
        'longitude' => -3.1869000,
        'status' => 'published',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('comments')->insert([
        'id' => Str::uuid7()->toString(),
        'tenant_id' => $tenantId,
        'place_id' => $placeId,
        'user_id' => $user->id,
        'rating' => $validRating,
        'body' => 'Rating válido',
        'status' => 'pending',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(DB::table('comments')->where('rating', $validRating)->count())->toBe(1);
})->with([
    'rating 1' => [1],
    'rating 5' => [5],
]);

it('enforces UNIQUE (tenant_id, slug) on categories and places while allowing same slug across tenants', function (): void {
    $tenantA = insertSchemaTenant('tenant-a');
    $tenantB = insertSchemaTenant('tenant-b');

    DB::table('categories')->insert([
        'id' => Str::uuid7()->toString(),
        'tenant_id' => $tenantA,
        'slug' => 'patrimonio',
        'name' => 'Patrimonio A',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('categories')->insert([
        'id' => Str::uuid7()->toString(),
        'tenant_id' => $tenantB,
        'slug' => 'patrimonio',
        'name' => 'Patrimonio B',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => DB::transaction(fn () => DB::table('categories')->insert([
        'id' => Str::uuid7()->toString(),
        'tenant_id' => $tenantA,
        'slug' => 'patrimonio',
        'name' => 'Patrimonio Duplicado',
        'created_at' => now(),
        'updated_at' => now(),
    ])))->toThrow(QueryException::class);

    DB::table('places')->insert([
        'id' => Str::uuid7()->toString(),
        'tenant_id' => $tenantA,
        'slug' => 'plaza-mayor',
        'name' => 'Plaza Mayor A',
        'summary' => 'Resumen A',
        'description_html' => '<p>A</p>',
        'latitude' => 37.3300000,
        'longitude' => -2.3000000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('places')->insert([
        'id' => Str::uuid7()->toString(),
        'tenant_id' => $tenantB,
        'slug' => 'plaza-mayor',
        'name' => 'Plaza Mayor B',
        'summary' => 'Resumen B',
        'description_html' => '<p>B</p>',
        'latitude' => 37.3400000,
        'longitude' => -2.3100000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => DB::transaction(fn () => DB::table('places')->insert([
        'id' => Str::uuid7()->toString(),
        'tenant_id' => $tenantA,
        'slug' => 'plaza-mayor',
        'name' => 'Plaza Mayor Duplicada',
        'summary' => 'Resumen Dup',
        'description_html' => '<p>Dup</p>',
        'latitude' => 37.3300000,
        'longitude' => -2.3000000,
        'created_at' => now(),
        'updated_at' => now(),
    ])))->toThrow(QueryException::class);

    expect(DB::table('categories')->where('slug', 'patrimonio')->count())->toBe(2)
        ->and(DB::table('places')->where('slug', 'plaza-mayor')->count())->toBe(2);
});

it('enforces FK constraint on sessions.user_id and cascades user deletion', function (): void {
    expect(fn () => DB::transaction(fn () => DB::table('sessions')->insert([
        'id' => Str::random(40),
        'user_id' => Str::uuid7()->toString(),
        'payload' => 'payload',
        'last_activity' => time(),
    ])))->toThrow(QueryException::class);

    $user = User::factory()->create();
    $sessionId = Str::random(40);

    DB::table('sessions')->insert([
        'id' => $sessionId,
        'user_id' => $user->id,
        'payload' => 'payload',
        'last_activity' => time(),
    ]);

    expect(DB::table('sessions')->where('id', $sessionId)->exists())->toBeTrue();

    $user->delete();

    expect(DB::table('sessions')->where('id', $sessionId)->exists())->toBeFalse();
});
