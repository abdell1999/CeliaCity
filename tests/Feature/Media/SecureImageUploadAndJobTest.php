<?php

declare(strict_types=1);

use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Media\Domain\MediaKind;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Media\Infrastructure\Jobs\ProcessUploadedImageJob;
use CeliaCity\Media\Infrastructure\Upload\SecureImageUploader;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function makeUploadTestTenant(string $id, string $slug, TenantStatus $status = TenantStatus::Active): Tenant
{
    $tenant = new Tenant(
        id: TenantId::fromString($id),
        slug: Slug::fromString($slug),
        customDomain: null,
        name: ucfirst($slug),
        tagline: 'Portal de '.ucfirst($slug),
        status: $status,
        theme: ThemeKey::Editorial,
        settings: new TenantSettings(
            shortDescription: 'Descripción breve',
            longDescription: 'Descripción larga',
            history: 'Historia municipal',
            contactEmail: EmailAddress::fromString('info@'.$slug.'.example'),
            mapCenterLat: 37.3478,
            mapCenterLng: -3.1825,
            mapZoom: 15,
            commentModeration: true,
        ),
    );

    app(TenantRepository::class)->save($tenant);

    return $tenant;
}

function makeUploadTestPlace(Tenant $tenant, string $id, string $slug): Place
{
    $place = new Place(
        id: PlaceId::fromString($id),
        tenantId: $tenant->id,
        slug: Slug::fromString($slug),
        name: ucfirst($slug),
        summary: 'Resumen.',
        descriptionHtml: '<p>Descripción</p>',
        coordinates: new Coordinates(37.3478, -3.1825),
        status: PlaceStatus::Published,
    );

    app(PlaceRepository::class)->save($place);

    return $place;
}

function createTempGdImage(string $format, int $width = 1200, int $height = 800): string
{
    $image = imagecreatetruecolor($width, $height);
    expect($image)->not->toBeFalse();

    $color = imagecolorallocate($image, 32, 128, 192);
    expect($color)->not->toBeFalse();
    imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $color);

    $path = tempnam(sys_get_temp_dir(), 'celiacity_img_');
    expect($path)->toBeString();

    if ($format === 'jpeg') {
        imagejpeg($image, $path, 90);
    } else {
        imagepng($image, $path);
    }

    imagedestroy($image);

    return $path;
}

function createTempPayloadFile(string $content): string
{
    $path = tempnam(sys_get_temp_dir(), 'celiacity_bad_');
    expect($path)->toBeString();
    file_put_contents($path, $content);

    return $path;
}

beforeEach(function (): void {
    Storage::fake('public');
    config()->set('media.disk', 'public');
    config()->set('media.max_image_bytes', 8 * 1024 * 1024);
});

afterEach(function (): void {
    app(TenantContext::class)->clear();
});

describe('SecureImageUploader', function (): void {
    it('rejects a PHP payload disguised as a JPEG file', function (): void {
        $tenant = makeUploadTestTenant('01950f4c-8d12-7b22-a3e1-6d09f34a0101', 'purullena');
        $tempPath = createTempPayloadFile("<?php echo 'pwned'; ?>");

        try {
            $file = new UploadedFile($tempPath, 'shell.jpg', 'image/jpeg', UPLOAD_ERR_OK, true);

            expect(fn () => app(SecureImageUploader::class)->upload($file, $tenant->id, 'Fake JPEG'))
                ->toThrow(InvalidValueObjectException::class);

            expect(Storage::disk('public')->allFiles())->toBe([])
                ->and(app(MediaRepository::class)->listForTenant($tenant->id))->toBe([]);
        } finally {
            @unlink($tempPath);
        }
    });

    it('rejects an SVG file containing script XSS', function (): void {
        $tenant = makeUploadTestTenant('01950f4c-8d12-7b22-a3e1-6d09f34a0102', 'purullena');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
        $tempPath = createTempPayloadFile($svg);

        try {
            $file = new UploadedFile($tempPath, 'xss.svg', 'image/svg+xml', UPLOAD_ERR_OK, true);

            expect(fn () => app(SecureImageUploader::class)->upload($file, $tenant->id, 'XSS SVG'))
                ->toThrow(InvalidValueObjectException::class);

            expect(Storage::disk('public')->allFiles())->toBe([])
                ->and(app(MediaRepository::class)->listForTenant($tenant->id))->toBe([]);
        } finally {
            @unlink($tempPath);
        }
    });

    it('rejects an image exceeding media.max_image_bytes', function (): void {
        config()->set('media.max_image_bytes', 256);

        $tenant = makeUploadTestTenant('01950f4c-8d12-7b22-a3e1-6d09f34a0103', 'purullena');
        $tempPath = createTempGdImage('png', 800, 600);

        try {
            $file = new UploadedFile($tempPath, 'large.png', 'image/png', UPLOAD_ERR_OK, true);

            expect(fn () => app(SecureImageUploader::class)->upload($file, $tenant->id, 'Too large'))
                ->toThrow(InvalidValueObjectException::class);

            expect(Storage::disk('public')->allFiles())->toBe([])
                ->and(app(MediaRepository::class)->listForTenant($tenant->id))->toBe([]);
        } finally {
            @unlink($tempPath);
        }
    });

    it('accepts real GD PNG and JPEG images, uses UUID storage paths, and sanitizes client filenames', function (): void {
        $tenant = makeUploadTestTenant('01950f4c-8d12-7b22-a3e1-6d09f34a0104', 'purullena');
        $place = makeUploadTestPlace($tenant, '01950f4c-8d12-7b22-a3e1-6d09f34b0104', 'cueva-museo');

        $pngPath = createTempGdImage('png', 1024, 768);
        $jpegPath = createTempGdImage('jpeg', 640, 480);

        try {
            $uploader = app(SecureImageUploader::class);

            $pngFile = new UploadedFile($pngPath, "../../evil.php.png\x00", 'text/plain', UPLOAD_ERR_OK, true);
            $pngAsset = $uploader->upload($pngFile, $tenant->id, 'Cueva PNG', $place->id);

            expect($pngAsset->kind)->toBe(MediaKind::Image)
                ->and($pngAsset->mimeType)->toBe('image/png')
                ->and($pngAsset->width)->toBe(1024)
                ->and($pngAsset->height)->toBe(768)
                ->and($pngAsset->placeId?->equals($place->id))->toBeTrue()
                ->and($pngAsset->originalName)->toBe('evil.php.png')
                ->and($pngAsset->path)->toMatch('#^tenants/'.preg_quote($tenant->id->value(), '#').'/media/[0-9a-f-]{36}\.png$#')
                ->and($pngAsset->path)->not->toContain('public/uploads')
                ->and($pngAsset->path)->not->toContain('evil')
                ->and(Storage::disk('public')->exists($pngAsset->path))->toBeTrue();

            $jpegFile = new UploadedFile($jpegPath, '..\\..\\photo.jpeg', 'application/octet-stream', UPLOAD_ERR_OK, true);
            $jpegAsset = $uploader->upload($jpegFile, $tenant->id, 'Cueva JPEG');

            expect($jpegAsset->mimeType)->toBe('image/jpeg')
                ->and($jpegAsset->width)->toBe(640)
                ->and($jpegAsset->height)->toBe(480)
                ->and($jpegAsset->originalName)->toBe('photo.jpeg')
                ->and($jpegAsset->path)->toMatch('#^tenants/'.preg_quote($tenant->id->value(), '#').'/media/[0-9a-f-]{36}\.jpg$#')
                ->and(Storage::disk('public')->exists($jpegAsset->path))->toBeTrue();
        } finally {
            @unlink($pngPath);
            @unlink($jpegPath);
        }
    });
});

describe('ProcessUploadedImageJob', function (): void {
    it('converts an uploaded PNG to WebP with a thumbnail, deletes the old file, and clears TenantContext', function (): void {
        config()->set('media.thumbnail_width', 640);
        config()->set('media.max_dimension', 2400);
        config()->set('media.webp_quality', 82);

        $tenant = makeUploadTestTenant('01950f4c-8d12-7b22-a3e1-6d09f34a0201', 'purullena');
        $tempPath = createTempGdImage('png', 1600, 1000);

        try {
            $file = new UploadedFile($tempPath, 'landscape.png', 'image/png', UPLOAD_ERR_OK, true);
            $asset = app(SecureImageUploader::class)->upload($file, $tenant->id, 'Landscape');
            $oldPath = $asset->path;

            $context = app(TenantContext::class);
            $context->set($tenant);

            $job = new ProcessUploadedImageJob($tenant->id->value(), $asset->id->value());
            app()->call([$job, 'handle']);

            expect($context->current())->toBeNull();

            $processed = app(MediaRepository::class)->findById($tenant->id, $asset->id);
            expect($processed)->not->toBeNull()
                ->and($processed?->mimeType)->toBe('image/webp')
                ->and($processed?->path)->toBe(sprintf('tenants/%s/media/%s.webp', $tenant->id->value(), $asset->id->value()))
                ->and($processed?->thumbnailPath)->toBe(sprintf('tenants/%s/media/%s_thumb.webp', $tenant->id->value(), $asset->id->value()))
                ->and($processed?->width)->toBe(1600)
                ->and($processed?->height)->toBe(1000)
                ->and($processed?->sizeBytes)->toBeGreaterThan(0);

            expect(Storage::disk('public')->exists($oldPath))->toBeFalse()
                ->and(Storage::disk('public')->exists((string) $processed?->path))->toBeTrue()
                ->and(Storage::disk('public')->exists((string) $processed?->thumbnailPath))->toBeTrue();

            $thumbInfo = getimagesizefromstring((string) Storage::disk('public')->get((string) $processed?->thumbnailPath));
            expect($thumbInfo)->toBeArray()
                ->and($thumbInfo[0])->toBe(640)
                ->and($thumbInfo[1])->toBe(400)
                ->and($thumbInfo['mime'])->toBe('image/webp');
        } finally {
            @unlink($tempPath);
        }
    });

    it('clears TenantContext even when mediaId is missing or invalid', function (): void {
        $tenant = makeUploadTestTenant('01950f4c-8d12-7b22-a3e1-6d09f34a0202', 'purullena');
        $context = app(TenantContext::class);

        $context->set($tenant);
        app()->call([new ProcessUploadedImageJob($tenant->id->value(), '01950f4c-8d12-7b22-a3e1-6d09f34a9999'), 'handle']);
        expect($context->current())->toBeNull();

        $context->set($tenant);
        app()->call([new ProcessUploadedImageJob($tenant->id->value(), 'not-a-uuid'), 'handle']);
        expect($context->current())->toBeNull();
    });

    it('prevents a job serialized for Tenant A from processing Tenant B media', function (): void {
        $tenantA = makeUploadTestTenant('01950f4c-8d12-7b22-a3e1-6d09f34a0301', 'purullena');
        $tenantB = makeUploadTestTenant('01950f4c-8d12-7b22-a3e1-6d09f34a0302', 'macael');
        $tempPath = createTempGdImage('png', 1000, 600);

        try {
            $file = new UploadedFile($tempPath, 'macael.png', 'image/png', UPLOAD_ERR_OK, true);
            $tenantBAsset = app(SecureImageUploader::class)->upload($file, $tenantB->id, 'Macael image');

            $job = new ProcessUploadedImageJob($tenantA->id->value(), $tenantBAsset->id->value());
            app()->call([$job, 'handle']);

            expect(app(TenantContext::class)->current())->toBeNull();

            $reloaded = app(MediaRepository::class)->findById($tenantB->id, $tenantBAsset->id);
            expect($reloaded)->not->toBeNull()
                ->and($reloaded?->mimeType)->toBe('image/png')
                ->and($reloaded?->path)->toBe($tenantBAsset->path)
                ->and($reloaded?->thumbnailPath)->toBeNull()
                ->and(Storage::disk('public')->exists($tenantBAsset->path))->toBeTrue();
        } finally {
            @unlink($tempPath);
        }
    });
});
