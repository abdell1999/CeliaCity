<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class ServiceDirectoryController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function __invoke(): Response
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
                'phone' => is_string($row->phone ?? null) ? $row->phone : null,
                'address' => is_string($row->address ?? null) ? $row->address : null,
                'hours' => is_string($row->hours ?? null) ? $row->hours : null,
                'sortOrder' => is_int($row->sort_order ?? null) ? $row->sort_order : 0,
            ])
            ->values()
            ->all();

        return Inertia::render('Tenant/Services', [
            'services' => $services,
        ]);
    }
}
