<?php

declare(strict_types=1);

use App\Models\User;
use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Community\Application\DeleteComment;
use CeliaCity\Community\Application\ListApprovedCommentsForPlace;
use CeliaCity\Community\Application\ListModerationQueue;
use CeliaCity\Community\Application\ModerateComment;
use CeliaCity\Community\Application\PostComment;
use CeliaCity\Community\Application\UpdateOwnComment;
use CeliaCity\Community\Domain\Comment;
use CeliaCity\Community\Domain\CommentAuthor;
use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Community\Domain\CommentRepository;
use CeliaCity\Community\Domain\CommentView;
use CeliaCity\Community\Domain\Exception\CommentNotFoundException;
use CeliaCity\Community\Domain\Exception\UnauthorizedCommentActionException;
use CeliaCity\Community\Domain\ModerationStatus;
use CeliaCity\Community\Domain\Rating;
use CeliaCity\Community\Infrastructure\Persistence\Eloquent\CommentModel;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function createCommunityTestTenant(string $id, string $slug): Tenant
{
    $tenant = new Tenant(
        id: TenantId::fromString($id),
        slug: Slug::fromString($slug),
        customDomain: null,
        name: ucfirst($slug),
        tagline: 'Portal de '.ucfirst($slug),
        status: TenantStatus::Active,
        theme: ThemeKey::Editorial,
        settings: new TenantSettings(
            shortDescription: 'Descripción breve',
            longDescription: 'Descripción larga',
            history: 'Historia municipal',
            contactEmail: EmailAddress::fromString('info@'.$slug.'.example'),
            mapCenterLat: 37.3478,
            mapCenterLng: -3.1825,
            mapZoom: 15,
            commentModeration: true,
        ),
    );

    app(TenantRepository::class)->save($tenant);

    return $tenant;
}

function createCommunityTestPlace(
    Tenant $tenant,
    string $id,
    string $slug,
    PlaceStatus $status = PlaceStatus::Published,
): Place {
    $place = new Place(
        id: PlaceId::fromString($id),
        tenantId: $tenant->id,
        slug: Slug::fromString($slug),
        name: ucfirst(str_replace('-', ' ', $slug)),
        summary: 'Resumen del lugar.',
        descriptionHtml: '<p>Descripción</p>',
        coordinates: new Coordinates(37.3478, -3.1825),
        status: $status,
    );

    app(PlaceRepository::class)->save($place);

    return $place;
}

afterEach(function (): void {
    app(TenantContext::class)->clear();
});

describe('Community Eloquent persistence and tenant isolation', function (): void {
    it('round-trips comments with rating, status, moderation metadata, and deletes', function (): void {
        $repo = app(CommentRepository::class);
        $purullena = createCommunityTestTenant('01950f4c-8d12-7b22-a3e1-5d09f34a0101', 'purullena');
        $place = createCommunityTestPlace($purullena, '01950f4c-8d12-7b22-a3e1-7d09f34b0101', 'cueva-museo');
        $author = User::factory()->create(['name' => 'Elena', 'email' => 'elena@purullena.example']);
        $moderator = User::factory()->create(['name' => 'Mod', 'email' => 'mod@purullena.example']);

        $createdAt = new DateTimeImmutable('2026-12-27 10:15:00');
        $moderatedAt = new DateTimeImmutable('2026-12-27 11:30:00');

        $comment = new Comment(
            id: CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34c0101'),
            tenantId: $purullena->id,
            placeId: $place->id,
            userId: UserId::fromString($author->id),
            rating: Rating::fromInt(5),
            body: 'Una visita inolvidable.',
            status: ModerationStatus::Pending,
            moderatedBy: null,
            moderatedAt: null,
            createdAt: $createdAt,
        );

        $repo->save($comment);

        $reloaded = $repo->findById($purullena->id, $comment->id);
        expect($reloaded)->not->toBeNull()
            ->and($reloaded?->id->equals($comment->id))->toBeTrue()
            ->and($reloaded?->tenantId->equals($purullena->id))->toBeTrue()
            ->and($reloaded?->placeId->equals($place->id))->toBeTrue()
            ->and($reloaded?->userId->equals(UserId::fromString($author->id)))->toBeTrue()
            ->and($reloaded?->rating->value())->toBe(5)
            ->and($reloaded?->body)->toBe('Una visita inolvidable.')
            ->and($reloaded?->status)->toBe(ModerationStatus::Pending)
            ->and($reloaded?->moderatedBy)->toBeNull()
            ->and($reloaded?->moderatedAt)->toBeNull()
            ->and($reloaded?->createdAt->format('Y-m-d H:i:s'))->toBe('2026-12-27 10:15:00');

        $approved = $comment->approve(UserId::fromString($moderator->id), $moderatedAt);
        $repo->save($approved);

        $afterApproval = $repo->findById($purullena->id, $comment->id);
        expect($afterApproval?->status)->toBe(ModerationStatus::Approved)
            ->and($afterApproval?->moderatedBy?->equals(UserId::fromString($moderator->id)))->toBeTrue()
            ->and($afterApproval?->moderatedAt?->format('Y-m-d H:i:s'))->toBe('2026-12-27 11:30:00');

        $repo->delete($purullena->id, $comment->id);
        expect($repo->findById($purullena->id, $comment->id))->toBeNull();
    });

    it('applies BelongsToTenant scope and auto-fills tenant_id from TenantContext', function (): void {
        $purullena = createCommunityTestTenant('01950f4c-8d12-7b22-a3e1-5d09f34a0201', 'purullena');
        $macael = createCommunityTestTenant('01950f4c-8d12-7b22-a3e1-5d09f34a0202', 'macael');

        $pPlace = createCommunityTestPlace($purullena, '01950f4c-8d12-7b22-a3e1-7d09f34b0201', 'plaza-p');
        $mPlace = createCommunityTestPlace($macael, '01950f4c-8d12-7b22-a3e1-7d09f34b0202', 'plaza-m');
        $user = User::factory()->create();

        $context = app(TenantContext::class);

        $context->set($purullena);
        $pRow = CommentModel::query()->create([
            'id' => '01950f4c-8d12-7b22-a3e1-8d09f34c0201',
            'place_id' => $pPlace->id->value(),
            'user_id' => $user->id,
            'rating' => 5,
            'body' => 'Purullena comment',
            'status' => ModerationStatus::Pending->value,
        ]);

        $context->set($macael);
        CommentModel::query()->create([
            'id' => '01950f4c-8d12-7b22-a3e1-8d09f34c0202',
            'place_id' => $mPlace->id->value(),
            'user_id' => $user->id,
            'rating' => 4,
            'body' => 'Macael comment',
            'status' => ModerationStatus::Pending->value,
        ]);

        $context->set($purullena);
        $scoped = CommentModel::query()->get();

        expect($pRow->tenant_id)->toBe($purullena->id->value())
            ->and($scoped)->toHaveCount(1)
            ->and($scoped[0]->body)->toBe('Purullena comment');
    });

    it('isolates cross-tenant reads, updates, deletes, place references, and ID collisions', function (): void {
        $repo = app(CommentRepository::class);
        $update = app(UpdateOwnComment::class);
        $delete = app(DeleteComment::class);

        $purullena = createCommunityTestTenant('01950f4c-8d12-7b22-a3e1-5d09f34a0301', 'purullena');
        $macael = createCommunityTestTenant('01950f4c-8d12-7b22-a3e1-5d09f34a0302', 'macael');

        $macaelPlace = createCommunityTestPlace($macael, '01950f4c-8d12-7b22-a3e1-7d09f34b0302', 'canteras');
        $user = User::factory()->create();
        $userId = UserId::fromString($user->id);

        $macaelComment = new Comment(
            id: CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34c0301'),
            tenantId: $macael->id,
            placeId: $macaelPlace->id,
            userId: $userId,
            rating: Rating::fromInt(5),
            body: 'Original Macael',
            status: ModerationStatus::Approved,
            moderatedBy: null,
            moderatedAt: null,
            createdAt: new DateTimeImmutable('2026-12-27 10:00:00'),
        );
        $repo->save($macaelComment);

        expect($repo->findById($purullena->id, $macaelComment->id))->toBeNull()
            ->and($repo->listApprovedForPlace($purullena->id, $macaelPlace->id))->toBe([])
            ->and($repo->listByStatus($purullena->id, ModerationStatus::Approved))->toBe([]);

        // Cross-tenant delete must be a no-op.
        $repo->delete($purullena->id, $macaelComment->id);
        expect($repo->findById($macael->id, $macaelComment->id)?->body)->toBe('Original Macael');

        // Cross-tenant use cases must throw CommentNotFoundException.
        expect(fn () => $update->execute($purullena->id, $macaelComment->id, $userId, 'Hack', Rating::fromInt(1), true))
            ->toThrow(CommentNotFoundException::class);
        expect(fn () => $delete->execute($purullena->id, $macaelComment->id, $userId, true))
            ->toThrow(CommentNotFoundException::class);

        // Saving a forged comment referencing another tenant's place must fail.
        $crossPlaceComment = new Comment(
            id: CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34c0302'),
            tenantId: $purullena->id,
            placeId: $macaelPlace->id,
            userId: $userId,
            rating: Rating::fromInt(3),
            body: 'Cross place',
            status: ModerationStatus::Pending,
            moderatedBy: null,
            moderatedAt: null,
            createdAt: new DateTimeImmutable('2026-12-27 10:00:00'),
        );
        expect(fn () => $repo->save($crossPlaceComment))->toThrow(PlaceNotFoundException::class);

        // Saving with a colliding primary key under another tenant must never overwrite Macael's row.
        $purullenaPlace = createCommunityTestPlace($purullena, '01950f4c-8d12-7b22-a3e1-7d09f34b0301', 'mirador');
        $forgedOverwrite = new Comment(
            id: $macaelComment->id,
            tenantId: $purullena->id,
            placeId: $purullenaPlace->id,
            userId: $userId,
            rating: Rating::fromInt(1),
            body: 'Hijacked',
            status: ModerationStatus::Approved,
            moderatedBy: null,
            moderatedAt: null,
            createdAt: new DateTimeImmutable('2026-12-27 10:00:00'),
        );
        expect(fn () => $repo->save($forgedOverwrite))->toThrow(QueryException::class);
        expect($repo->findById($macael->id, $macaelComment->id)?->body)->toBe('Original Macael');
    });

    it('filters listApprovedForPlace to approved only, orders newest-first, and leaks zero user PII', function (): void {
        $repo = app(CommentRepository::class);
        $purullena = createCommunityTestTenant('01950f4c-8d12-7b22-a3e1-5d09f34a0401', 'purullena');
        $place = createCommunityTestPlace($purullena, '01950f4c-8d12-7b22-a3e1-7d09f34b0401', 'mirador');

        $author = User::factory()->create([
            'name' => 'Sofía Gómez',
            'email' => 'secret-email@example.test',
            'avatar_path' => 'avatars/sofia.webp',
        ]);
        $authorId = UserId::fromString($author->id);

        $olderApproved = new Comment(
            id: CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34c0401'),
            tenantId: $purullena->id,
            placeId: $place->id,
            userId: $authorId,
            rating: Rating::fromInt(4),
            body: 'Primero aprobado',
            status: ModerationStatus::Approved,
            moderatedBy: null,
            moderatedAt: null,
            createdAt: new DateTimeImmutable('2026-12-27 09:00:00'),
        );
        $newerApproved = new Comment(
            id: CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34c0402'),
            tenantId: $purullena->id,
            placeId: $place->id,
            userId: $authorId,
            rating: Rating::fromInt(5),
            body: 'Segundo aprobado',
            status: ModerationStatus::Approved,
            moderatedBy: null,
            moderatedAt: null,
            createdAt: new DateTimeImmutable('2026-12-27 11:00:00'),
        );
        $olderPending = new Comment(
            id: CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34c0403'),
            tenantId: $purullena->id,
            placeId: $place->id,
            userId: $authorId,
            rating: Rating::fromInt(3),
            body: 'Pendiente antiguo',
            status: ModerationStatus::Pending,
            moderatedBy: null,
            moderatedAt: null,
            createdAt: new DateTimeImmutable('2026-12-27 08:00:00'),
        );
        $newerPending = new Comment(
            id: CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34c0404'),
            tenantId: $purullena->id,
            placeId: $place->id,
            userId: $authorId,
            rating: Rating::fromInt(2),
            body: 'Pendiente reciente',
            status: ModerationStatus::Pending,
            moderatedBy: null,
            moderatedAt: null,
            createdAt: new DateTimeImmutable('2026-12-27 12:00:00'),
        );
        $rejected = new Comment(
            id: CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34c0405'),
            tenantId: $purullena->id,
            placeId: $place->id,
            userId: $authorId,
            rating: Rating::fromInt(1),
            body: 'Rechazado',
            status: ModerationStatus::Rejected,
            moderatedBy: null,
            moderatedAt: null,
            createdAt: new DateTimeImmutable('2026-12-27 13:00:00'),
        );

        foreach ([$olderApproved, $newerApproved, $olderPending, $newerPending, $rejected] as $comment) {
            $repo->save($comment);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $approvedViews = $repo->listApprovedForPlace($purullena->id, $place->id);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        expect($queries)->toHaveCount(1);
        $sql = strtolower($queries[0]['query']);
        expect($sql)
            ->not->toContain('email')
            ->not->toContain('password')
            ->not->toContain('remember_token')
            ->not->toContain('is_super_admin');

        expect(array_map(fn (CommentView $v): string => $v->comment->body, $approvedViews))
            ->toBe(['Segundo aprobado', 'Primero aprobado'])
            ->and($approvedViews[0]->author->id->equals($authorId))->toBeTrue()
            ->and($approvedViews[0]->author->name)->toBe('Sofía Gómez')
            ->and($approvedViews[0]->author->avatarPath)->toBe('avatars/sofia.webp');

        $authorProps = array_map(
            fn (ReflectionProperty $p): string => $p->getName(),
            (new ReflectionClass(CommentAuthor::class))->getProperties(),
        );
        expect($authorProps)->toEqualCanonicalizing(['id', 'name', 'avatarPath']);

        $pendingQueue = $repo->listByStatus($purullena->id, ModerationStatus::Pending);
        expect(array_map(fn (CommentView $v): string => $v->comment->body, $pendingQueue))
            ->toBe(['Pendiente reciente', 'Pendiente antiguo']);
    });

    it('runs PostComment -> ModerateComment(Approved) -> ListApprovedCommentsForPlace end-to-end', function (): void {
        $purullena = createCommunityTestTenant('01950f4c-8d12-7b22-a3e1-5d09f34a0501', 'purullena');
        $place = createCommunityTestPlace($purullena, '01950f4c-8d12-7b22-a3e1-7d09f34b0501', 'cerro-san-marcos');
        $draft = createCommunityTestPlace($purullena, '01950f4c-8d12-7b22-a3e1-7d09f34b0502', 'borrador', PlaceStatus::Draft);

        $author = User::factory()->create(['name' => 'Diego', 'avatar_path' => null]);
        $otherUser = User::factory()->create(['name' => 'Otro']);
        $moderator = User::factory()->create(['name' => 'Admin']);

        $authorId = UserId::fromString($author->id);
        $otherId = UserId::fromString($otherUser->id);
        $moderatorId = UserId::fromString($moderator->id);

        $post = app(PostComment::class);
        $moderate = app(ModerateComment::class);
        $listApproved = app(ListApprovedCommentsForPlace::class);
        $listQueue = app(ListModerationQueue::class);
        $update = app(UpdateOwnComment::class);
        $delete = app(DeleteComment::class);

        expect(fn () => $post->execute($purullena->id, $draft->id, $authorId, Rating::fromInt(5), 'Draft place', true))
            ->toThrow(PlaceNotFoundException::class);

        $posted = $post->execute(
            $purullena->id,
            $place->id,
            $authorId,
            Rating::fromInt(5),
            'Atardecer espectacular.',
            true,
        );

        expect($posted->status)->toBe(ModerationStatus::Pending)
            ->and($listApproved->execute($purullena->id, $place->id))->toBe([])
            ->and($listQueue->execute($purullena->id))->toHaveCount(1);

        // Non-owner cannot edit or delete.
        expect(fn () => $update->execute($purullena->id, $posted->id, $otherId, 'Nope', Rating::fromInt(1), true))
            ->toThrow(UnauthorizedCommentActionException::class);
        expect(fn () => $delete->execute($purullena->id, $posted->id, $otherId, false))
            ->toThrow(UnauthorizedCommentActionException::class);

        $approved = $moderate->execute($purullena->id, $posted->id, $moderatorId, ModerationStatus::Approved);
        expect($approved->status)->toBe(ModerationStatus::Approved)
            ->and($approved->moderatedBy?->equals($moderatorId))->toBeTrue()
            ->and($approved->moderatedAt)->not->toBeNull();

        $views = $listApproved->execute($purullena->id, $place->id);
        expect($views)->toHaveCount(1)
            ->and($views[0]->comment->id->equals($posted->id))->toBeTrue()
            ->and($views[0]->author->name)->toBe('Diego')
            ->and($views[0]->author->avatarPath)->toBeNull()
            ->and($listQueue->execute($purullena->id))->toBe([]);
    });
});
