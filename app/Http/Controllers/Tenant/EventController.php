<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class EventController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->require();

        $rows = DB::table('events')
            ->leftJoin('places', 'events.place_id', '=', 'places.id')
            ->where('events.tenant_id', $tenant->id->value())
            ->where('events.is_published', true)
            ->orderBy('events.starts_at')
            ->select([
                'events.id',
                'events.slug',
                'events.title',
                'events.summary',
                'events.location_name',
                'events.starts_at',
                'events.ends_at',
                'places.slug as place_slug',
                'places.name as place_name',
            ])
            ->get()
            ->map(static fn (object $row): array => [
                'id' => is_string($row->id ?? null) ? $row->id : '',
                'slug' => is_string($row->slug ?? null) ? $row->slug : '',
                'title' => is_string($row->title ?? null) ? $row->title : '',
                'summary' => is_string($row->summary ?? null) ? $row->summary : '',
                'locationName' => is_string($row->location_name ?? null) ? $row->location_name : null,
                'placeSlug' => is_string($row->place_slug ?? null) ? $row->place_slug : null,
                'placeName' => is_string($row->place_name ?? null) ? $row->place_name : null,
                'startsAt' => is_string($row->starts_at ?? null) ? $row->starts_at : '',
                'endsAt' => is_string($row->ends_at ?? null) ? $row->ends_at : null,
            ])
            ->values()
            ->all();

        return Inertia::render('Tenant/Events', [
            'events' => $rows,
        ]);
    }

    public function ics(Request $request): HttpResponse
    {
        $tenant = $this->tenantContext->require();
        $slug = $request->route('slug');
        if (! is_string($slug) || $slug === '') {
            abort(404);
        }

        $row = DB::table('events')
            ->where('tenant_id', $tenant->id->value())
            ->where('slug', $slug)
            ->where('is_published', true)
            ->first();

        if ($row === null) {
            abort(404);
        }

        $startsRaw = is_string($row->starts_at ?? null) ? $row->starts_at : 'now';
        $starts = Carbon::parse($startsRaw)->utc();
        $ends = is_string($row->ends_at ?? null) && $row->ends_at !== ''
            ? Carbon::parse($row->ends_at)->utc()
            : (clone $starts)->addHours(2);

        $uid = (is_string($row->id ?? null) ? $row->id : $slug).'@celiacity';
        $summary = $this->icsEscape(is_string($row->title ?? null) ? $row->title : '');
        $desc = $this->icsEscape(is_string($row->summary ?? null) ? $row->summary : '');
        $location = $this->icsEscape(is_string($row->location_name ?? null) ? $row->location_name : $tenant->name);
        $url = route('tenant.events.index');

        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//CeliaCity//Municipal Agenda//ES',
            'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            'UID:'.$uid,
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$starts->format('Ymd\THis\Z'),
            'DTEND:'.$ends->format('Ymd\THis\Z'),
            'SUMMARY:'.$summary,
            'DESCRIPTION:'.$desc,
            'LOCATION:'.$location,
            'URL:'.$url,
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="evento-'.$slug.'.ics"',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function icsEscape(string $value): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\;', '\,', '\n', '\n', '\n'],
            $value,
        );
    }
}
