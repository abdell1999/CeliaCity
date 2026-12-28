<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use CeliaCity\Catalog\Application\ListPlaces;
use CeliaCity\Catalog\Domain\ItineraryRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class SearchController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ListPlaces $listPlaces,
        private readonly ItineraryRepository $itineraries,
    ) {}

    public function __invoke(Request $request): Response
    {
        $tenant = $this->tenantContext->require();
        $locale = app()->getLocale();
        $defaultLocale = $tenant->settings->defaultLocale;
        $rawQuery = $request->query('q');
        $query = is_string($rawQuery) ? trim($rawQuery) : '';
        $needle = $this->normalize($query);

        $results = [
            'places' => [],
            'itineraries' => [],
            'events' => [],
            'announcements' => [],
        ];

        if ($needle !== '') {
            foreach ($this->listPlaces->execute($tenant->id, status: PlaceStatus::Published) as $place) {
                $loc = $place->localized($locale, $defaultLocale);
                if (str_contains($this->normalize($loc->name.' '.$loc->summary), $needle)) {
                    $results['places'][] = [
                        'slug' => $loc->slug->value(),
                        'name' => $loc->name,
                        'summary' => $loc->summary,
                    ];
                }
            }

            foreach ($this->itineraries->listForTenant($tenant->id, publishedOnly: true) as $itin) {
                $loc = $itin->localized($locale, $defaultLocale);
                if (str_contains($this->normalize($loc->name.' '.$loc->summary), $needle)) {
                    $results['itineraries'][] = [
                        'slug' => $loc->slug->value(),
                        'name' => $loc->name,
                        'summary' => $loc->summary,
                    ];
                }
            }

            $events = DB::table('events')
                ->where('tenant_id', $tenant->id->value())
                ->where('is_published', true)
                ->orderBy('starts_at')
                ->get();
            foreach ($events as $row) {
                $title = is_string($row->title ?? null) ? $row->title : '';
                $summary = is_string($row->summary ?? null) ? $row->summary : '';
                if (str_contains($this->normalize($title.' '.$summary), $needle)) {
                    $results['events'][] = [
                        'slug' => is_string($row->slug ?? null) ? $row->slug : '',
                        'title' => $title,
                        'summary' => $summary,
                    ];
                }
            }

            $anns = DB::table('announcements')
                ->where('tenant_id', $tenant->id->value())
                ->where('is_published', true)
                ->where(static function ($q): void {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->orderByDesc('created_at')
                ->get();
            foreach ($anns as $row) {
                $title = is_string($row->title ?? null) ? $row->title : '';
                $body = is_string($row->body ?? null) ? $row->body : '';
                if (str_contains($this->normalize($title.' '.$body), $needle)) {
                    $results['announcements'][] = [
                        'id' => is_string($row->id ?? null) ? $row->id : '',
                        'title' => $title,
                        'severity' => is_string($row->severity ?? null) ? $row->severity : 'info',
                    ];
                }
            }
        }

        return Inertia::render('Tenant/Search', [
            'query' => $query,
            'results' => $results,
        ]);
    }

    private function normalize(string $value): string
    {
        $lower = mb_strtolower(trim($value));
        $trans = class_exists(\Transliterator::class)
            ? \Transliterator::create('Any-Latin; Latin-ASCII')?->transliterate($lower)
            : null;

        return is_string($trans) ? $trans : $lower;
    }
}
