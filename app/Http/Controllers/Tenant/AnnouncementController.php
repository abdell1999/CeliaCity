<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class AnnouncementController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->require();

        $rows = DB::table('announcements')
            ->where('tenant_id', $tenant->id->value())
            ->where('is_published', true)
            ->where(static function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => is_string($row->id ?? null) ? $row->id : '',
                'title' => is_string($row->title ?? null) ? $row->title : '',
                'body' => is_string($row->body ?? null) ? $row->body : '',
                'severity' => is_string($row->severity ?? null) ? $row->severity : 'info',
                'isPinned' => (bool) ($row->is_pinned ?? false),
                'expiresAt' => is_string($row->expires_at ?? null) ? $row->expires_at : null,
                'createdAt' => is_string($row->created_at ?? null) ? $row->created_at : '',
            ])
            ->values()
            ->all();

        return Inertia::render('Tenant/Announcements', [
            'announcements' => $rows,
        ]);
    }
}
