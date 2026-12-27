<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use CeliaCity\Catalog\Application\ListCategories;
use CeliaCity\Catalog\Application\ListPlaces;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Community\Application\ListModerationQueue;
use CeliaCity\Community\Domain\ModerationStatus;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Inertia\Inertia;
use Inertia\Response;

final class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ListPlaces $listPlaces,
        private readonly ListCategories $listCategories,
        private readonly MediaRepository $media,
        private readonly ListModerationQueue $listModerationQueue,
    ) {}

    public function __invoke(): Response
    {
        $tenant = $this->tenantContext->require();
        $places = $this->listPlaces->execute($tenant->id);

        $publishedPlaces = 0;
        $draftPlaces = 0;
        $archivedPlaces = 0;

        foreach ($places as $place) {
            match ($place->status) {
                PlaceStatus::Published => $publishedPlaces++,
                PlaceStatus::Draft => $draftPlaces++,
                PlaceStatus::Archived => $archivedPlaces++,
            };
        }

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'publishedPlaces' => $publishedPlaces,
                'draftPlaces' => $draftPlaces,
                'archivedPlaces' => $archivedPlaces,
                'categories' => count($this->listCategories->execute($tenant->id)),
                'mediaAssets' => count($this->media->listForTenant($tenant->id)),
                'pendingComments' => count($this->listModerationQueue->execute($tenant->id, ModerationStatus::Pending)),
            ],
        ]);
    }
}
