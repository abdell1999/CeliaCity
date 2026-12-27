<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use CeliaCity\Catalog\Application\GetPlaceBySlug;
use CeliaCity\Community\Application\DeleteComment;
use CeliaCity\Community\Application\PostComment;
use CeliaCity\Community\Application\UpdateOwnComment;
use CeliaCity\Community\Domain\Comment;
use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Community\Domain\Rating;
use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CommentController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly GetPlaceBySlug $getPlaceBySlug,
        private readonly PostComment $postComment,
        private readonly UpdateOwnComment $updateOwnComment,
        private readonly DeleteComment $deleteComment,
        private readonly MembershipRepository $memberships,
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $user = $this->authenticatedUser($request);
        $slug = $this->parseSlug($request, 'slug');

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:'.Rating::MIN, 'max:'.Rating::MAX],
            'body' => ['required', 'string', 'max:'.Comment::MAX_BODY_LENGTH],
        ]);

        $place = $this->getPlaceBySlug->execute($tenant->id, $slug, publishedOnly: true);

        $rating = $this->intValue($validated['rating'] ?? null);
        $body = is_string($validated['body'] ?? null) ? $validated['body'] : '';

        $this->postComment->execute(
            tenantId: $tenant->id,
            placeId: $place->id,
            userId: UserId::fromString($user->id),
            rating: Rating::fromInt($rating),
            body: $body,
            requiresModeration: $tenant->settings->commentModeration,
        );

        $message = $tenant->settings->commentModeration
            ? 'Comentario enviado. Está pendiente de aprobación.'
            : 'Comentario publicado correctamente.';

        return redirect()
            ->back()
            ->with('success', $message);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $user = $this->authenticatedUser($request);
        $commentId = $this->parseCommentId($request, 'commentId');

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:'.Rating::MIN, 'max:'.Rating::MAX],
            'body' => ['required', 'string', 'max:'.Comment::MAX_BODY_LENGTH],
        ]);

        $rating = $this->intValue($validated['rating'] ?? null);
        $body = is_string($validated['body'] ?? null) ? $validated['body'] : '';

        $this->updateOwnComment->execute(
            tenantId: $tenant->id,
            commentId: $commentId,
            actorId: UserId::fromString($user->id),
            body: $body,
            rating: Rating::fromInt($rating),
            requiresReModeration: $tenant->settings->commentModeration,
        );

        $message = $tenant->settings->commentModeration
            ? 'Comentario actualizado. Está pendiente de aprobación.'
            : 'Comentario actualizado correctamente.';

        return redirect()
            ->back()
            ->with('success', $message);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $user = $this->authenticatedUser($request);
        $commentId = $this->parseCommentId($request, 'commentId');
        $actorId = UserId::fromString($user->id);

        $role = $this->memberships->roleFor($tenant->id, $actorId);
        $canModerate = $user->is_super_admin || ($role?->canModerateComments() ?? false);

        $this->deleteComment->execute(
            tenantId: $tenant->id,
            commentId: $commentId,
            actorId: $actorId,
            canModerate: $canModerate,
        );

        return redirect()
            ->back()
            ->with('success', 'Comentario eliminado correctamente.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }

    private function parseSlug(Request $request, string $name): Slug
    {
        $raw = $request->route($name);

        if (! is_string($raw) || $raw === '') {
            abort(404);
        }

        try {
            return Slug::fromString($raw);
        } catch (InvalidValueObjectException) {
            abort(404);
        }
    }

    private function parseCommentId(Request $request, string $name): CommentId
    {
        $raw = $request->route($name);

        if (! is_string($raw) || $raw === '') {
            abort(404);
        }

        try {
            return CommentId::fromString($raw);
        } catch (InvalidValueObjectException) {
            abort(404);
        }
    }

    private function intValue(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        return 0;
    }
}
