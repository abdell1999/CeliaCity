<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogger;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AdminAnnouncementController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->require();

        $rows = DB::table('announcements')
            ->where('tenant_id', $tenant->id->value())
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => is_string($row->id ?? null) ? $row->id : '',
                'title' => is_string($row->title ?? null) ? $row->title : '',
                'body' => is_string($row->body ?? null) ? $row->body : '',
                'severity' => is_string($row->severity ?? null) ? $row->severity : 'info',
                'isPinned' => (bool) ($row->is_pinned ?? false),
                'isPublished' => (bool) ($row->is_published ?? true),
                'expiresAt' => is_string($row->expires_at ?? null) ? substr($row->expires_at, 0, 10) : '',
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Announcements/Index', [
            'announcements' => $rows,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:5000'],
            'severity' => ['required', Rule::in(['info', 'warning', 'urgent'])],
            'isPinned' => ['nullable', 'boolean'],
            'isPublished' => ['nullable', 'boolean'],
            'expiresAt' => ['nullable', 'date'],
        ]);

        $id = (string) Str::uuid7();
        $title = is_string($validated['title'] ?? null) ? $validated['title'] : '';

        DB::table('announcements')->insert([
            'id' => $id,
            'tenant_id' => $tenant->id->value(),
            'title' => $title,
            'body' => is_string($validated['body'] ?? null) ? $validated['body'] : '',
            'severity' => is_string($validated['severity'] ?? null) ? $validated['severity'] : 'info',
            'is_pinned' => $request->boolean('isPinned'),
            'is_published' => $request->boolean('isPublished', true),
            'expires_at' => is_string($validated['expiresAt'] ?? null) && $validated['expiresAt'] !== '' ? $validated['expiresAt'].' 23:59:59' : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $actor = $request->user();
        $this->audit->record($tenant->id, $actor instanceof User ? $actor : null, 'announcement.created', 'announcement', $id, $title);

        return redirect()->back()->with('success', 'Aviso creado correctamente.');
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $id = $request->route('id');
        if (! is_string($id) || ! Str::isUuid($id)) {
            abort(404);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:5000'],
            'severity' => ['required', Rule::in(['info', 'warning', 'urgent'])],
            'isPinned' => ['nullable', 'boolean'],
            'isPublished' => ['nullable', 'boolean'],
            'expiresAt' => ['nullable', 'date'],
        ]);

        $title = is_string($validated['title'] ?? null) ? $validated['title'] : '';

        $updated = DB::table('announcements')
            ->where('tenant_id', $tenant->id->value())
            ->where('id', $id)
            ->update([
                'title' => $title,
                'body' => is_string($validated['body'] ?? null) ? $validated['body'] : '',
                'severity' => is_string($validated['severity'] ?? null) ? $validated['severity'] : 'info',
                'is_pinned' => $request->boolean('isPinned'),
                'is_published' => $request->boolean('isPublished', true),
                'expires_at' => is_string($validated['expiresAt'] ?? null) && $validated['expiresAt'] !== '' ? $validated['expiresAt'].' 23:59:59' : null,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            abort(404);
        }

        $actor = $request->user();
        $this->audit->record($tenant->id, $actor instanceof User ? $actor : null, 'announcement.updated', 'announcement', $id, $title);

        return redirect()->back()->with('success', 'Aviso actualizado correctamente.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $id = $request->route('id');
        if (! is_string($id) || ! Str::isUuid($id)) {
            abort(404);
        }

        DB::table('announcements')->where('tenant_id', $tenant->id->value())->where('id', $id)->delete();
        $actor = $request->user();
        $this->audit->record($tenant->id, $actor instanceof User ? $actor : null, 'announcement.deleted', 'announcement', $id, $id);

        return redirect()->back()->with('success', 'Aviso eliminado correctamente.');
    }
}
