<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class LegalController extends Controller
{
    public const CONSENT_COOKIE_NAME = 'cc_consent';

    public function notice(): Response
    {
        $credits = DB::table('media_assets')
            ->join('tenants', 'media_assets.tenant_id', '=', 'tenants.id')
            ->where('media_assets.alt_text', 'like', '%Foto:%')
            ->orderBy('tenants.name')
            ->orderBy('media_assets.alt_text')
            ->select([
                'tenants.name as tenant_name',
                'media_assets.alt_text',
            ])
            ->get()
            ->map(static fn (object $row): array => [
                'tenant' => is_string($row->tenant_name ?? null) ? $row->tenant_name : '',
                'credit' => is_string($row->alt_text ?? null) ? $row->alt_text : '',
            ])
            ->values()
            ->all();

        return Inertia::render('Legal/Show', [
            'document' => 'notice',
            'photoCredits' => $credits,
        ]);
    }

    public function privacy(): Response
    {
        return Inertia::render('Legal/Show', [
            'document' => 'privacy',
        ]);
    }

    public function cookies(): Response
    {
        return Inertia::render('Legal/Show', [
            'document' => 'cookies',
        ]);
    }
}
