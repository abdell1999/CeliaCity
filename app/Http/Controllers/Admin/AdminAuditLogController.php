<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class AdminAuditLogController extends Controller
{
    /** @var list<string> */
    private const array SUBJECT_TYPES = ['place', 'category', 'itinerary', 'media', 'comment', 'member', 'settings', 'tenant'];

    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function index(Request $request): Response
    {
        $tenant = $this->tenantContext->require();
        $filterRaw = $request->query('type');
        $activeType = is_string($filterRaw) && in_array($filterRaw, self::SUBJECT_TYPES, true)
            ? $filterRaw
            : null;

        $query = DB::table('audit_logs')
            ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->where('audit_logs.tenant_id', $tenant->id->value())
            ->select([
                'audit_logs.id',
                'audit_logs.action',
                'audit_logs.subject_type',
                'audit_logs.subject_id',
                'audit_logs.subject_label',
                'audit_logs.metadata',
                'audit_logs.created_at',
                'users.name as actor_name',
            ])
            ->orderByDesc('audit_logs.created_at');

        if ($activeType !== null) {
            $query->where('audit_logs.subject_type', $activeType);
        }

        $entries = $query->limit(100)->get()->map(static function (object $row): array {
            $metaRaw = $row->metadata ?? null;
            $metadata = [];
            if (is_string($metaRaw) && $metaRaw !== '') {
                $decoded = json_decode($metaRaw, true);
                if (is_array($decoded)) {
                    $metadata = $decoded;
                }
            }

            return [
                'id' => is_string($row->id ?? null) ? $row->id : '',
                'action' => is_string($row->action ?? null) ? $row->action : '',
                'subjectType' => is_string($row->subject_type ?? null) ? $row->subject_type : '',
                'subjectId' => is_string($row->subject_id ?? null) ? $row->subject_id : null,
                'subjectLabel' => is_string($row->subject_label ?? null) ? $row->subject_label : '',
                'actorName' => is_string($row->actor_name ?? null) ? $row->actor_name : null,
                'metadata' => $metadata,
                'createdAt' => is_string($row->created_at ?? null) ? $row->created_at : '',
            ];
        })->values()->all();

        return Inertia::render('Admin/Audit/Index', [
            'entries' => $entries,
            'activeType' => $activeType,
        ]);
    }
}
