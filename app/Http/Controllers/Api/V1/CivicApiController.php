<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class CivicApiController extends Controller
{
    public function __construct(
        private readonly ApiContext $apiContext,
    ) {}

    public function announcements(Request $request): JsonResponse
    {
        $tenant = $this->apiContext->requireTenant($request);
        $data = DB::table('announcements')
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
            ])
            ->values()
            ->all();

        return response()->json(['data' => $data, 'meta' => ['tenant' => $tenant->slug->value(), 'total' => count($data)]]);
    }

    public function events(Request $request): JsonResponse
    {
        $tenant = $this->apiContext->requireTenant($request);
        $prefix = is_string(config('tenancy.path_prefix', 't')) ? trim((string) config('tenancy.path_prefix', 't'), '/') : 't';
        $data = DB::table('events')
            ->where('tenant_id', $tenant->id->value())
            ->where('is_published', true)
            ->orderBy('starts_at')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => is_string($row->id ?? null) ? $row->id : '',
                'slug' => is_string($row->slug ?? null) ? $row->slug : '',
                'title' => is_string($row->title ?? null) ? $row->title : '',
                'summary' => is_string($row->summary ?? null) ? $row->summary : '',
                'locationName' => is_string($row->location_name ?? null) ? $row->location_name : null,
                'startsAt' => is_string($row->starts_at ?? null) ? $row->starts_at : '',
                'endsAt' => is_string($row->ends_at ?? null) ? $row->ends_at : null,
                'icsUrl' => url(sprintf('/%s/%s/agenda/%s/ics', $prefix, $tenant->slug->value(), is_string($row->slug ?? null) ? $row->slug : '')),
            ])
            ->values()
            ->all();

        return response()->json(['data' => $data, 'meta' => ['tenant' => $tenant->slug->value(), 'total' => count($data)]]);
    }
}
