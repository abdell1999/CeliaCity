<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class AuditLogger
{
    /**
     * @param  array<string, scalar|list<string>|null>  $metadata
     */
    public function record(
        TenantId $tenantId,
        ?User $actor,
        string $action,
        string $subjectType,
        ?string $subjectId,
        string $subjectLabel,
        array $metadata = [],
    ): void {
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid7(),
            'tenant_id' => $tenantId->value(),
            'user_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => mb_substr(trim($subjectLabel), 0, 180),
            'metadata' => $metadata === [] ? null : json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
