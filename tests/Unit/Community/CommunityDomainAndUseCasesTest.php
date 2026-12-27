<?php

declare(strict_types=1);

use CeliaCity\Catalog\Domain\CategoryId;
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
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Application\Clock;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

function makeCommunityTenantId(string $suffix = '0001'): TenantId
{
    return TenantId::fromString('01950f4c-8d12-7b22-a3e1-5d09f34a'.$suffix);
}

function makeCommunityUserId(string $suffix = '0001'): UserId
{
    return UserId::fromString('01950f4c-8d12-7b22-a3e1-6d09f34a'.$suffix);
}

function makeCommunityPlace(
    TenantId $tenantId,
    string $id = '01950f4c-8d12-7b22-a3e1-7d09f34a0001',
    PlaceStatus $status = PlaceStatus::Published,
    string $slug = 'cueva-museo',
): Place {
    return new Place(
        id: PlaceId::fromString($id),
        tenantId: $tenantId,
        slug: Slug::fromString($slug),
        name: 'Cueva Museo',
        summary: 'Patrimonio troglodita.',
        descriptionHtml: '<p>Descripción</p>',
        coordinates: new Coordinates(37.3478, -3.1825),
        status: $status,
    );
}

function makeCommunityComment(
    ?CommentId $id = null,
    ?TenantId $tenantId = null,
    ?PlaceId $placeId = null,
    ?UserId $userId = null,
    ?Rating $rating = null,
    string $body = 'Muy recomendable.',
    ModerationStatus $status = ModerationStatus::Pending,
    ?UserId $moderatedBy = null,
    ?DateTimeImmutable $moderatedAt = null,
    ?DateTimeImmutable $createdAt = null,
): Comment {
    return new Comment(
        id: $id ?? CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34a0001'),
        tenantId: $tenantId ?? makeCommunityTenantId(),
        placeId: $placeId ?? PlaceId::fromString('01950f4c-8d12-7b22-a3e1-7d09f34a0001'),
        userId: $userId ?? makeCommunityUserId(),
        rating: $rating ?? Rating::fromInt(5),
        body: $body,
        status: $status,
        moderatedBy: $moderatedBy,
        moderatedAt: $moderatedAt,
        createdAt: $createdAt ?? new DateTimeImmutable('2026-12-27T10:00:00+00:00'),
    );
}

/**
 * @param  list<Comment>  $initial
 * @param  array<string, CommentAuthor>  $authors
 */
function inMemoryCommentRepository(array $initial = [], array $authors = []): CommentRepository
{
    return new class($initial, $authors) implements CommentRepository
    {
        /** @var array<string, Comment> */
        private array $items = [];

        /**
         * @param  list<Comment>  $initial
         * @param  array<string, CommentAuthor>  $authors
         */
        public function __construct(array $initial, private array $authors)
        {
            foreach ($initial as $comment) {
                $this->items[$comment->id->value()] = $comment;
            }
        }

        public function findById(TenantId $tenantId, CommentId $id): ?Comment
        {
            $comment = $this->items[$id->value()] ?? null;

            return $comment !== null && $comment->tenantId->equals($tenantId) ? $comment : null;
        }

        public function listApprovedForPlace(TenantId $tenantId, PlaceId $placeId): array
        {
            return $this->filterViews(
                static fn (Comment $c): bool => $c->tenantId->equals($tenantId)
                    && $c->placeId->equals($placeId)
                    && $c->status === ModerationStatus::Approved,
            );
        }

        public function listByStatus(TenantId $tenantId, ModerationStatus $status): array
        {
            return $this->filterViews(
                static fn (Comment $c): bool => $c->tenantId->equals($tenantId)
                    && $c->status === $status,
            );
        }

        public function save(Comment $comment): void
        {
            $this->items[$comment->id->value()] = $comment;
        }

        public function delete(TenantId $tenantId, CommentId $id): void
        {
            $existing = $this->items[$id->value()] ?? null;

            if ($existing !== null && $existing->tenantId->equals($tenantId)) {
                unset($this->items[$id->value()]);
            }
        }

        /**
         * @param  callable(Comment): bool  $predicate
         * @return list<CommentView>
         */
        private function filterViews(callable $predicate): array
        {
            $filtered = array_values(array_filter($this->items, $predicate));
            usort($filtered, static fn (Comment $a, Comment $b): int => $b->createdAt <=> $a->createdAt ?: strcmp($b->id->value(), $a->id->value()));

            return array_map(
                fn (Comment $comment): CommentView => new CommentView(
                    $comment,
                    $this->authors[$comment->userId->value()] ?? new CommentAuthor($comment->userId, 'Usuario', null),
                ),
                $filtered,
            );
        }
    };
}

/**
 * @param  list<Place>  $initial
 */
function inMemoryPlaceRepositoryForCommunity(array $initial = []): PlaceRepository
{
    return new class($initial) implements PlaceRepository
    {
        /** @var array<string, Place> */
        private array $items = [];

        /** @param list<Place> $initial */
        public function __construct(array $initial)
        {
            foreach ($initial as $place) {
                $this->items[$place->id->value()] = $place;
            }
        }

        public function findById(TenantId $tenantId, PlaceId $id): ?Place
        {
            $place = $this->items[$id->value()] ?? null;

            return $place !== null && $place->tenantId->equals($tenantId) ? $place : null;
        }

        public function findPublishedBySlug(TenantId $tenantId, Slug $slug): ?Place
        {
            return null;
        }

        public function findBySlug(TenantId $tenantId, Slug $slug): ?Place
        {
            return null;
        }

        public function listForTenant(
            TenantId $tenantId,
            ?PlaceStatus $status = null,
            ?CategoryId $categoryId = null,
            ?bool $featuredOnly = null,
        ): array {
            return [];
        }

        public function save(Place $place): void
        {
            $this->items[$place->id->value()] = $place;
        }

        public function delete(TenantId $tenantId, PlaceId $id): void
        {
            unset($this->items[$id->value()]);
        }
    };
}

function fixedClock(string $iso): Clock
{
    return new class($iso) implements Clock
    {
        public function __construct(private string $iso) {}

        public function now(): DateTimeImmutable
        {
            return new DateTimeImmutable($this->iso);
        }
    };
}

function communitySequenceIds(string ...$ids): IdGenerator
{
    return new class($ids) implements IdGenerator
    {
        private int $index = 0;

        /** @param list<string> $ids */
        public function __construct(private array $ids) {}

        public function next(): string
        {
            return $this->ids[$this->index++];
        }
    };
}

describe('Community domain value objects and entities', function (): void {
    it('accepts valid Rating values 1 through 5 and supports equality', function (int $value): void {
        $rating = Rating::fromInt($value);

        expect($rating->value())->toBe($value)
            ->and($rating->equals(new Rating($value)))->toBeTrue();
    })->with([1, 2, 3, 4, 5]);

    it('rejects out-of-range Rating values', function (int $value): void {
        expect(fn () => Rating::fromInt($value))
            ->toThrow(InvalidValueObjectException::class);
    })->with([-1, 0, 6, 100]);

    it('validates Comment body trimming, emptiness, and 2000-character max', function (): void {
        $trimmed = makeCommunityComment(body: '  Gran lugar  ');
        expect($trimmed->body)->toBe('Gran lugar');

        $atLimit = makeCommunityComment(body: str_repeat('a', 2000));
        expect(mb_strlen($atLimit->body))->toBe(2000);

        expect(fn () => makeCommunityComment(body: ''))
            ->toThrow(InvalidValueObjectException::class);
        expect(fn () => makeCommunityComment(body: "   \n\t  "))
            ->toThrow(InvalidValueObjectException::class);
        expect(fn () => makeCommunityComment(body: str_repeat('a', 2001)))
            ->toThrow(InvalidValueObjectException::class);
    });

    it('supports immutable editBody, approve, reject, and isOwnedBy helpers', function (): void {
        $owner = makeCommunityUserId('0001');
        $other = makeCommunityUserId('0002');
        $moderator = makeCommunityUserId('0003');
        $moderatedAt = new DateTimeImmutable('2026-12-27T12:00:00+00:00');

        $comment = makeCommunityComment(userId: $owner, status: ModerationStatus::Pending);
        expect($comment->isOwnedBy($owner))->toBeTrue()
            ->and($comment->isOwnedBy($other))->toBeFalse();

        $approved = $comment->approve($moderator, $moderatedAt);
        expect($approved->status)->toBe(ModerationStatus::Approved)
            ->and($approved->moderatedBy?->equals($moderator))->toBeTrue()
            ->and($approved->moderatedAt)->toBe($moderatedAt)
            ->and($comment->status)->toBe(ModerationStatus::Pending);

        $editedWithoutReMod = $approved->editBody('Texto editado', Rating::fromInt(4), false);
        expect($editedWithoutReMod->body)->toBe('Texto editado')
            ->and($editedWithoutReMod->rating->value())->toBe(4)
            ->and($editedWithoutReMod->status)->toBe(ModerationStatus::Approved)
            ->and($editedWithoutReMod->moderatedBy?->equals($moderator))->toBeTrue()
            ->and($editedWithoutReMod->moderatedAt)->toBe($moderatedAt);

        $editedWithReMod = $approved->editBody('Otro texto', Rating::fromInt(3), true);
        expect($editedWithReMod->body)->toBe('Otro texto')
            ->and($editedWithReMod->rating->value())->toBe(3)
            ->and($editedWithReMod->status)->toBe(ModerationStatus::Pending)
            ->and($editedWithReMod->moderatedBy)->toBeNull()
            ->and($editedWithReMod->moderatedAt)->toBeNull();

        $rejected = $comment->reject($moderator, $moderatedAt);
        expect($rejected->status)->toBe(ModerationStatus::Rejected)
            ->and($rejected->moderatedBy?->equals($moderator))->toBeTrue()
            ->and($rejected->moderatedAt)->toBe($moderatedAt);
    });

    it('exposes only safe non-PII fields on CommentAuthor', function (): void {
        $author = new CommentAuthor(makeCommunityUserId(), '  Ana  ', '  ');
        expect($author->name)->toBe('Ana')
            ->and($author->avatarPath)->toBeNull();

        expect(fn () => new CommentAuthor(makeCommunityUserId(), '   '))
            ->toThrow(InvalidValueObjectException::class);

        $props = array_map(
            fn (ReflectionProperty $p): string => $p->getName(),
            (new ReflectionClass(CommentAuthor::class))->getProperties(),
        );
        expect($props)->toEqualCanonicalizing(['id', 'name', 'avatarPath']);
    });
});

describe('Community use cases', function (): void {
    it('PostComment respects requiresModeration and rejects missing, draft, or cross-tenant places', function (): void {
        $tenantA = makeCommunityTenantId('0001');
        $tenantB = makeCommunityTenantId('0002');
        $user = makeCommunityUserId('0001');

        $published = makeCommunityPlace($tenantA, '01950f4c-8d12-7b22-a3e1-7d09f34a0001', PlaceStatus::Published);
        $draft = makeCommunityPlace($tenantA, '01950f4c-8d12-7b22-a3e1-7d09f34a0002', PlaceStatus::Draft, 'borrador');
        $otherTenantPlace = makeCommunityPlace($tenantB, '01950f4c-8d12-7b22-a3e1-7d09f34a0003', PlaceStatus::Published, 'otro');

        $commentsRepo = inMemoryCommentRepository();
        $placesRepo = inMemoryPlaceRepositoryForCommunity([$published, $draft, $otherTenantPlace]);
        $clock = fixedClock('2026-12-27T14:00:00+00:00');
        $post = new PostComment(
            communitySequenceIds(
                '01950f4c-8d12-7b22-a3e1-8d09f34a0001',
                '01950f4c-8d12-7b22-a3e1-8d09f34a0002',
            ),
            $clock,
            $placesRepo,
            $commentsRepo,
        );

        $pending = $post->execute($tenantA, $published->id, $user, Rating::fromInt(5), 'Excelente', true);
        expect($pending->status)->toBe(ModerationStatus::Pending)
            ->and($pending->moderatedBy)->toBeNull()
            ->and($pending->moderatedAt)->toBeNull()
            ->and($pending->createdAt)->toEqual($clock->now())
            ->and($commentsRepo->findById($tenantA, $pending->id))->not->toBeNull();

        $approved = $post->execute($tenantA, $published->id, $user, Rating::fromInt(4), 'Directo', false);
        expect($approved->status)->toBe(ModerationStatus::Approved);

        $missingPlaceId = PlaceId::fromString('01950f4c-8d12-7b22-a3e1-7d09f34a9999');
        expect(fn () => $post->execute($tenantA, $missingPlaceId, $user, Rating::fromInt(5), 'Hola', true))
            ->toThrow(PlaceNotFoundException::class);
        expect(fn () => $post->execute($tenantA, $draft->id, $user, Rating::fromInt(5), 'Hola', true))
            ->toThrow(PlaceNotFoundException::class);
        expect(fn () => $post->execute($tenantA, $otherTenantPlace->id, $user, Rating::fromInt(5), 'Hola', true))
            ->toThrow(PlaceNotFoundException::class);
    });

    it('UpdateOwnComment allows only the owner and prevents IDOR', function (): void {
        $tenantA = makeCommunityTenantId('0001');
        $tenantB = makeCommunityTenantId('0002');
        $owner = makeCommunityUserId('0001');
        $attacker = makeCommunityUserId('0002');
        $moderator = makeCommunityUserId('0003');

        $comment = makeCommunityComment(
            tenantId: $tenantA,
            userId: $owner,
            status: ModerationStatus::Approved,
            moderatedBy: $moderator,
            moderatedAt: new DateTimeImmutable('2026-12-27T11:00:00+00:00'),
        );
        $repo = inMemoryCommentRepository([$comment]);
        $update = new UpdateOwnComment($repo);

        expect(fn () => $update->execute($tenantA, $comment->id, $attacker, 'Hackeado', Rating::fromInt(1), true))
            ->toThrow(UnauthorizedCommentActionException::class);

        expect(fn () => $update->execute($tenantB, $comment->id, $owner, 'Cross tenant', Rating::fromInt(2), true))
            ->toThrow(CommentNotFoundException::class);

        $updated = $update->execute($tenantA, $comment->id, $owner, 'Edición legítima', Rating::fromInt(4), true);
        expect($updated->body)->toBe('Edición legítima')
            ->and($updated->rating->value())->toBe(4)
            ->and($updated->status)->toBe(ModerationStatus::Pending)
            ->and($updated->moderatedBy)->toBeNull()
            ->and($updated->moderatedAt)->toBeNull()
            ->and($repo->findById($tenantA, $comment->id)?->body)->toBe('Edición legítima');
    });

    it('DeleteComment allows owner or moderator and rejects unauthorized users', function (): void {
        $tenantA = makeCommunityTenantId('0001');
        $tenantB = makeCommunityTenantId('0002');
        $owner = makeCommunityUserId('0001');
        $stranger = makeCommunityUserId('0002');
        $moderator = makeCommunityUserId('0003');

        $c1 = makeCommunityComment(id: CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34a0001'), tenantId: $tenantA, userId: $owner);
        $c2 = makeCommunityComment(id: CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34a0002'), tenantId: $tenantA, userId: $owner);
        $repo = inMemoryCommentRepository([$c1, $c2]);
        $delete = new DeleteComment($repo);

        expect(fn () => $delete->execute($tenantA, $c1->id, $stranger, false))
            ->toThrow(UnauthorizedCommentActionException::class);
        expect(fn () => $delete->execute($tenantB, $c1->id, $moderator, true))
            ->toThrow(CommentNotFoundException::class);

        $delete->execute($tenantA, $c1->id, $owner, false);
        expect($repo->findById($tenantA, $c1->id))->toBeNull();

        $delete->execute($tenantA, $c2->id, $moderator, true);
        expect($repo->findById($tenantA, $c2->id))->toBeNull();
    });

    it('ModerateComment sets status, moderatedBy, and moderatedAt and rejects Pending decision', function (): void {
        $tenantA = makeCommunityTenantId('0001');
        $moderator = makeCommunityUserId('0003');
        $comment = makeCommunityComment(tenantId: $tenantA, status: ModerationStatus::Pending);
        $repo = inMemoryCommentRepository([$comment]);
        $clock = fixedClock('2026-12-27T15:30:00+00:00');
        $moderate = new ModerateComment($clock, $repo);

        expect(fn () => $moderate->execute($tenantA, $comment->id, $moderator, ModerationStatus::Pending))
            ->toThrow(InvalidValueObjectException::class);

        $approved = $moderate->execute($tenantA, $comment->id, $moderator, ModerationStatus::Approved);
        expect($approved->status)->toBe(ModerationStatus::Approved)
            ->and($approved->moderatedBy?->equals($moderator))->toBeTrue()
            ->and($approved->moderatedAt)->toEqual($clock->now());

        $rejected = $moderate->execute($tenantA, $comment->id, $moderator, ModerationStatus::Rejected);
        expect($rejected->status)->toBe(ModerationStatus::Rejected)
            ->and($rejected->moderatedBy?->equals($moderator))->toBeTrue()
            ->and($rejected->moderatedAt)->toEqual($clock->now());

        expect(fn () => $moderate->execute($tenantA, CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34a9999'), $moderator, ModerationStatus::Approved))
            ->toThrow(CommentNotFoundException::class);
    });

    it('lists approved comments for a place and moderation queue by status', function (): void {
        $tenantA = makeCommunityTenantId('0001');
        $placeA = PlaceId::fromString('01950f4c-8d12-7b22-a3e1-7d09f34a0001');
        $user = makeCommunityUserId('0001');
        $author = new CommentAuthor($user, 'Lucía', 'avatars/lucia.webp');

        $approved = makeCommunityComment(
            id: CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34a0001'),
            tenantId: $tenantA,
            placeId: $placeA,
            userId: $user,
            status: ModerationStatus::Approved,
        );
        $pending = makeCommunityComment(
            id: CommentId::fromString('01950f4c-8d12-7b22-a3e1-8d09f34a0002'),
            tenantId: $tenantA,
            placeId: $placeA,
            userId: $user,
            status: ModerationStatus::Pending,
        );

        $repo = inMemoryCommentRepository([$approved, $pending], [$user->value() => $author]);

        $publicList = (new ListApprovedCommentsForPlace($repo))->execute($tenantA, $placeA);
        expect($publicList)->toHaveCount(1)
            ->and($publicList[0]->comment->id->equals($approved->id))->toBeTrue()
            ->and($publicList[0]->author->name)->toBe('Lucía');

        $queue = (new ListModerationQueue($repo))->execute($tenantA);
        expect($queue)->toHaveCount(1)
            ->and($queue[0]->comment->id->equals($pending->id))->toBeTrue();
    });
});
