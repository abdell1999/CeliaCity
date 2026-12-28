<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Presenters\CatalogPresenter;
use App\Models\User;
use App\Support\AuditLogger;
use CeliaCity\Community\Application\DeleteComment;
use CeliaCity\Community\Application\ListModerationQueue;
use CeliaCity\Community\Application\ModerateComment;
use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Community\Domain\CommentView;
use CeliaCity\Community\Domain\ModerationStatus;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AdminCommentController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ListModerationQueue $listModerationQueue,
        private readonly ModerateComment $moderateComment,
        private readonly DeleteComment $deleteComment,
        private readonly CatalogPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $tenant = $this->tenantContext->require();

        $validated = $request->validate([
            'status' => ['nullable', Rule::in([
                ModerationStatus::Pending->value,
                ModerationStatus::Approved->value,
                ModerationStatus::Rejected->value,
            ])],
        ]);

        $statusRaw = is_string($validated['status'] ?? null)
            ? $validated['status']
            : ModerationStatus::Pending->value;
        $status = ModerationStatus::from($statusRaw);

        $comments = array_map(
            fn (CommentView $view): array => [
                ...$this->presenter->commentView($view),
                'placeId' => $view->comment->placeId->value(),
            ],
            $this->listModerationQueue->execute($tenant->id, $status),
        );

        return Inertia::render('Admin/Comments/Index', [
            'comments' => $comments,
            'status' => $status->value,
        ]);
    }

    public function moderate(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $user = $this->authenticatedUser($request);
        $commentId = $this->parseCommentId($request, 'commentId');

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                ModerationStatus::Approved->value,
                ModerationStatus::Rejected->value,
            ])],
        ]);

        $statusValue = is_string($validated['status'] ?? null) ? $validated['status'] : '';
        $decision = ModerationStatus::from($statusValue);

        $this->moderateComment->execute(
            tenantId: $tenant->id,
            commentId: $commentId,
            moderatorId: UserId::fromString($user->id),
            decision: $decision,
        );
        $this->audit->record(
            $tenant->id,
            $user,
            'comment.moderated',
            'comment',
            $commentId->value(),
            $commentId->value(),
            ['decision' => $decision->value],
        );

        return redirect()
            ->back()
            ->with('success', 'Comentario moderado correctamente.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $user = $this->authenticatedUser($request);
        $commentId = $this->parseCommentId($request, 'commentId');

        $this->deleteComment->execute(
            tenantId: $tenant->id,
            commentId: $commentId,
            actorId: UserId::fromString($user->id),
            canModerate: true,
        );
        $this->audit->record(
            $tenant->id,
            $user,
            'comment.deleted',
            'comment',
            $commentId->value(),
            $commentId->value(),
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
}
