<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogger;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class AdminEventController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->require();

        $rows = DB::table('events')
            ->where('tenant_id', $tenant->id->value())
            ->orderByDesc('starts_at')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => is_string($row->id ?? null) ? $row->id : '',
                'slug' => is_string($row->slug ?? null) ? $row->slug : '',
                'title' => is_string($row->title ?? null) ? $row->title : '',
                'summary' => is_string($row->summary ?? null) ? $row->summary : '',
                'locationName' => is_string($row->location_name ?? null) ? $row->location_name : '',
                'startsAt' => is_string($row->starts_at ?? null) ? substr(str_replace(' ', 'T', $row->starts_at), 0, 16) : '',
                'endsAt' => is_string($row->ends_at ?? null) ? substr(str_replace(' ', 'T', $row->ends_at), 0, 16) : '',
                'isPublished' => (bool) ($row->is_published ?? true),
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Events/Index', [
            'events' => $rows,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:160'],
            'summary' => ['required', 'string', 'max:320'],
            'locationName' => ['nullable', 'string', 'max:180'],
            'startsAt' => ['required', 'date'],
            'endsAt' => ['nullable', 'date', 'after_or_equal:startsAt'],
            'isPublished' => ['nullable', 'boolean'],
        ]);

        $title = is_string($validated['title'] ?? null) ? $validated['title'] : '';
        $slugRaw = is_string($validated['slug'] ?? null) ? trim($validated['slug']) : '';
        $slug = $slugRaw !== '' ? Slug::fromString($slugRaw)->value() : Slug::fromText($title)->value();
        $id = (string) Str::uuid7();

        DB::table('events')->insert([
            'id' => $id,
            'tenant_id' => $tenant->id->value(),
            'place_id' => null,
            'slug' => $slug,
            'title' => $title,
            'summary' => is_string($validated['summary'] ?? null) ? $validated['summary'] : '',
            'location_name' => is_string($validated['locationName'] ?? null) && trim($validated['locationName']) !== '' ? trim($validated['locationName']) : null,
            'starts_at' => $validated['startsAt'],
            'ends_at' => is_string($validated['endsAt'] ?? null) && $validated['endsAt'] !== '' ? $validated['endsAt'] : null,
            'is_published' => $request->boolean('isPublished', true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $actor = $request->user();
        $this->audit->record($tenant->id, $actor instanceof User ? $actor : null, 'event.created', 'event', $id, $title);

        return redirect()->back()->with('success', 'Evento creado correctamente.');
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
            'summary' => ['required', 'string', 'max:320'],
            'locationName' => ['nullable', 'string', 'max:180'],
            'startsAt' => ['required', 'date'],
            'endsAt' => ['nullable', 'date', 'after_or_equal:startsAt'],
            'isPublished' => ['nullable', 'boolean'],
        ]);

        $title = is_string($validated['title'] ?? null) ? $validated['title'] : '';
        $updated = DB::table('events')
            ->where('tenant_id', $tenant->id->value())
            ->where('id', $id)
            ->update([
                'title' => $title,
                'summary' => is_string($validated['summary'] ?? null) ? $validated['summary'] : '',
                'location_name' => is_string($validated['locationName'] ?? null) && trim($validated['locationName']) !== '' ? trim($validated['locationName']) : null,
                'starts_at' => $validated['startsAt'],
                'ends_at' => is_string($validated['endsAt'] ?? null) && $validated['endsAt'] !== '' ? $validated['endsAt'] : null,
                'is_published' => $request->boolean('isPublished', true),
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            abort(404);
        }

        $actor = $request->user();
        $this->audit->record($tenant->id, $actor instanceof User ? $actor : null, 'event.updated', 'event', $id, $title);

        return redirect()->back()->with('success', 'Evento actualizado correctamente.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $id = $request->route('id');
        if (! is_string($id) || ! Str::isUuid($id)) {
            abort(404);
        }

        DB::table('events')->where('tenant_id', $tenant->id->value())->where('id', $id)->delete();
        $actor = $request->user();
        $this->audit->record($tenant->id, $actor instanceof User ? $actor : null, 'event.deleted', 'event', $id, $id);

        return redirect()->back()->with('success', 'Evento eliminado correctamente.');
    }
}
