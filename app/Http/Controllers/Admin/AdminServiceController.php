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

final class AdminServiceController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->require();

        $services = DB::table('public_services')
            ->where('tenant_id', $tenant->id->value())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => is_string($row->id ?? null) ? $row->id : '',
                'name' => is_string($row->name ?? null) ? $row->name : '',
                'category' => is_string($row->category ?? null) ? $row->category : 'municipal',
                'phone' => is_string($row->phone ?? null) ? $row->phone : '',
                'address' => is_string($row->address ?? null) ? $row->address : '',
                'hours' => is_string($row->hours ?? null) ? $row->hours : '',
                'sortOrder' => is_int($row->sort_order ?? null) ? $row->sort_order : 0,
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Services/Index', [
            'services' => $services,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(['emergency', 'health', 'municipal', 'culture', 'transport'])],
            'phone' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:255'],
            'hours' => ['nullable', 'string', 'max:180'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);

        $id = (string) Str::uuid7();
        $name = is_string($validated['name'] ?? null) ? $validated['name'] : '';

        DB::table('public_services')->insert([
            'id' => $id,
            'tenant_id' => $tenant->id->value(),
            'name' => $name,
            'category' => is_string($validated['category'] ?? null) ? $validated['category'] : 'municipal',
            'phone' => $this->nullableTrim($validated['phone'] ?? null),
            'address' => $this->nullableTrim($validated['address'] ?? null),
            'hours' => $this->nullableTrim($validated['hours'] ?? null),
            'sort_order' => is_numeric($validated['sortOrder'] ?? null) ? (int) $validated['sortOrder'] : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $actor = $request->user();
        $this->audit->record($tenant->id, $actor instanceof User ? $actor : null, 'service.created', 'service', $id, $name);

        return redirect()->back()->with('success', 'Servicio añadido correctamente.');
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $id = $request->route('id');
        if (! is_string($id) || ! Str::isUuid($id)) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(['emergency', 'health', 'municipal', 'culture', 'transport'])],
            'phone' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:255'],
            'hours' => ['nullable', 'string', 'max:180'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);

        $name = is_string($validated['name'] ?? null) ? $validated['name'] : '';
        $updated = DB::table('public_services')
            ->where('tenant_id', $tenant->id->value())
            ->where('id', $id)
            ->update([
                'name' => $name,
                'category' => is_string($validated['category'] ?? null) ? $validated['category'] : 'municipal',
                'phone' => $this->nullableTrim($validated['phone'] ?? null),
                'address' => $this->nullableTrim($validated['address'] ?? null),
                'hours' => $this->nullableTrim($validated['hours'] ?? null),
                'sort_order' => is_numeric($validated['sortOrder'] ?? null) ? (int) $validated['sortOrder'] : 0,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            abort(404);
        }

        $actor = $request->user();
        $this->audit->record($tenant->id, $actor instanceof User ? $actor : null, 'service.updated', 'service', $id, $name);

        return redirect()->back()->with('success', 'Servicio actualizado correctamente.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $id = $request->route('id');
        if (! is_string($id) || ! Str::isUuid($id)) {
            abort(404);
        }

        DB::table('public_services')->where('tenant_id', $tenant->id->value())->where('id', $id)->delete();
        $actor = $request->user();
        $this->audit->record($tenant->id, $actor instanceof User ? $actor : null, 'service.deleted', 'service', $id, $id);

        return redirect()->back()->with('success', 'Servicio eliminado correctamente.');
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
