<?php

declare(strict_types=1);

namespace CeliaCity\Community\Infrastructure\Persistence\Eloquent;

use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Infrastructure\Persistence\Eloquent\PlaceModel;
use CeliaCity\Community\Domain\Comment;
use CeliaCity\Community\Domain\CommentAuthor;
use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Community\Domain\CommentRepository;
use CeliaCity\Community\Domain\CommentView;
use CeliaCity\Community\Domain\ModerationStatus;
use CeliaCity\Community\Domain\Rating;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\TenantScope;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class EloquentCommentRepository implements CommentRepository
{
    public function findById(TenantId $tenantId, CommentId $id): ?Comment
    {
        $model = $this->baseQuery($tenantId)
            ->where('comments.id', $id->value())
            ->first();

        return $model instanceof CommentModel ? $this->toDomain($model) : null;
    }

    /**
     * @return list<CommentView>
     */
    public function listApprovedForPlace(TenantId $tenantId, PlaceId $placeId): array
    {
        return $this->queryCommentViews(
            tenantId: $tenantId,
            status: ModerationStatus::Approved,
            placeId: $placeId,
        );
    }

    /**
     * @return list<CommentView>
     */
    public function listByStatus(TenantId $tenantId, ModerationStatus $status): array
    {
        return $this->queryCommentViews(
            tenantId: $tenantId,
            status: $status,
            placeId: null,
        );
    }

    public function save(Comment $comment): void
    {
        DB::transaction(static function () use ($comment): void {
            $placeExists = PlaceModel::query()
                ->withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $comment->tenantId->value())
                ->where('id', $comment->placeId->value())
                ->exists();

            if (! $placeExists) {
                throw PlaceNotFoundException::forId($comment->placeId);
            }

            CommentModel::query()
                ->withoutGlobalScope(TenantScope::class)
                ->updateOrCreate(
                    [
                        'id' => $comment->id->value(),
                        'tenant_id' => $comment->tenantId->value(),
                    ],
                    [
                        'place_id' => $comment->placeId->value(),
                        'user_id' => $comment->userId->value(),
                        'rating' => $comment->rating->value(),
                        'body' => $comment->body,
                        'status' => $comment->status->value,
                        'moderated_by' => $comment->moderatedBy?->value(),
                        'moderated_at' => $comment->moderatedAt,
                        'created_at' => $comment->createdAt,
                    ],
                );
        });
    }

    public function delete(TenantId $tenantId, CommentId $id): void
    {
        CommentModel::query()
            ->where('tenant_id', $tenantId->value())
            ->where('id', $id->value())
            ->delete();
    }

    /**
     * @return list<CommentView>
     */
    private function queryCommentViews(
        TenantId $tenantId,
        ModerationStatus $status,
        ?PlaceId $placeId,
    ): array {
        $query = $this->baseQuery($tenantId)
            ->join('users', 'users.id', '=', 'comments.user_id')
            ->where('comments.status', $status->value);

        if ($placeId !== null) {
            $query->where('comments.place_id', $placeId->value());
        }

        $rows = $query
            ->orderByDesc('comments.created_at')
            ->orderByDesc('comments.id')
            ->select([
                'comments.id as id',
                'comments.tenant_id as tenant_id',
                'comments.place_id as place_id',
                'comments.user_id as user_id',
                'comments.rating as rating',
                'comments.body as body',
                'comments.status as status',
                'comments.moderated_by as moderated_by',
                'comments.moderated_at as moderated_at',
                'comments.created_at as created_at',
                'users.id as author_id',
                'users.name as author_name',
                'users.avatar_path as author_avatar_path',
            ])
            ->toBase()
            ->get();

        $views = [];
        foreach ($rows as $row) {
            $views[] = $this->rowToView($row);
        }

        return $views;
    }

    /**
     * @return Builder<CommentModel>
     */
    private function baseQuery(TenantId $tenantId): Builder
    {
        return CommentModel::query()
            ->where('comments.tenant_id', $tenantId->value());
    }

    private function toDomain(CommentModel $model): Comment
    {
        return new Comment(
            id: CommentId::fromString($model->id),
            tenantId: TenantId::fromString($model->tenant_id),
            placeId: PlaceId::fromString($model->place_id),
            userId: UserId::fromString($model->user_id),
            rating: Rating::fromInt($model->rating),
            body: $model->body,
            status: ModerationStatus::from($model->status),
            moderatedBy: $model->moderated_by !== null ? UserId::fromString($model->moderated_by) : null,
            moderatedAt: $model->moderated_at,
            createdAt: $model->created_at,
        );
    }

    private function rowToView(object $row): CommentView
    {
        $id = $row->id ?? null;
        $tenantId = $row->tenant_id ?? null;
        $placeId = $row->place_id ?? null;
        $userId = $row->user_id ?? null;
        $rating = $row->rating ?? null;
        $body = $row->body ?? null;
        $status = $row->status ?? null;
        $moderatedBy = $row->moderated_by ?? null;
        $moderatedAt = $row->moderated_at ?? null;
        $createdAt = $row->created_at ?? null;
        $authorId = $row->author_id ?? null;
        $authorName = $row->author_name ?? null;
        $authorAvatarPath = $row->author_avatar_path ?? null;

        if (
            ! is_string($id)
            || ! is_string($tenantId)
            || ! is_string($placeId)
            || ! is_string($userId)
            || ! is_int($rating)
            || ! is_string($body)
            || ! is_string($status)
            || ($moderatedBy !== null && ! is_string($moderatedBy))
            || ($moderatedAt !== null && ! is_string($moderatedAt))
            || ! is_string($createdAt)
            || ! is_string($authorId)
            || ! is_string($authorName)
            || ($authorAvatarPath !== null && ! is_string($authorAvatarPath))
        ) {
            throw new RuntimeException('Unexpected row structure while listing comments.');
        }

        $comment = new Comment(
            id: CommentId::fromString($id),
            tenantId: TenantId::fromString($tenantId),
            placeId: PlaceId::fromString($placeId),
            userId: UserId::fromString($userId),
            rating: Rating::fromInt($rating),
            body: $body,
            status: ModerationStatus::from($status),
            moderatedBy: $moderatedBy !== null ? UserId::fromString($moderatedBy) : null,
            moderatedAt: $moderatedAt !== null ? new DateTimeImmutable($moderatedAt) : null,
            createdAt: new DateTimeImmutable($createdAt),
        );

        $author = new CommentAuthor(
            id: UserId::fromString($authorId),
            name: $authorName,
            avatarPath: $authorAvatarPath,
        );

        return new CommentView($comment, $author);
    }
}
