<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogger;
use CeliaCity\Identity\Application\AssignTenantMemberRole;
use CeliaCity\Identity\Application\ListTenantMembers;
use CeliaCity\Identity\Application\RemoveTenantMember;
use CeliaCity\Identity\Domain\MemberSummary;
use CeliaCity\Identity\Domain\TenantRole;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class AdminMemberController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ListTenantMembers $listMembers,
        private readonly AssignTenantMemberRole $assignRole,
        private readonly RemoveTenantMember $removeMember,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->require();

        $members = array_map(
            static fn (MemberSummary $member): array => [
                'userId' => $member->userId->value(),
                'name' => $member->name,
                'email' => $member->email->value(),
                'avatarPath' => $member->avatarPath,
                'role' => $member->role->value,
            ],
            $this->listMembers->execute($tenant->id),
        );

        return Inertia::render('Admin/Members/Index', [
            'members' => $members,
            'roles' => array_map(
                static fn (TenantRole $role): string => $role->value,
                TenantRole::cases(),
            ),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role' => ['required', Rule::enum(TenantRole::class)],
        ]);

        $email = is_string($validated['email'] ?? null) ? $validated['email'] : '';
        $roleValue = is_string($validated['role'] ?? null) ? $validated['role'] : '';
        $role = TenantRole::from($roleValue);

        $user = User::query()->where('email', $email)->first();

        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'email' => 'No se ha encontrado ningún usuario con ese correo electrónico.',
            ]);
        }

        $this->assignRole->execute($tenant->id, UserId::fromString($user->id), $role);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'member.role_assigned',
            'member',
            $user->id,
            $user->name,
            ['role' => $role->value],
        );

        return redirect()
            ->back()
            ->with('success', 'Rol asignado correctamente.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $targetUserId = $this->parseUserId($request, 'userId');

        $members = $this->listMembers->execute($tenant->id);
        $adminCount = 0;
        $targetMember = null;

        foreach ($members as $member) {
            if ($member->role === TenantRole::TenantAdmin) {
                $adminCount++;
            }

            if ($member->userId->equals($targetUserId)) {
                $targetMember = $member;
            }
        }

        if ($targetMember !== null && $targetMember->role === TenantRole::TenantAdmin && $adminCount <= 1) {
            throw ValidationException::withMessages([
                'member' => 'No se puede eliminar al último administrador de la ciudad.',
            ]);
        }

        $this->removeMember->execute($tenant->id, $targetUserId);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'member.removed',
            'member',
            $targetUserId->value(),
            $targetMember !== null ? $targetMember->name : $targetUserId->value(),
        );

        return redirect()
            ->back()
            ->with('success', 'Miembro eliminado correctamente.');
    }

    private function parseUserId(Request $request, string $name): UserId
    {
        $raw = $request->route($name);

        if (! is_string($raw) || $raw === '') {
            abort(404);
        }

        try {
            return UserId::fromString($raw);
        } catch (InvalidValueObjectException) {
            abort(404);
        }
    }
}
