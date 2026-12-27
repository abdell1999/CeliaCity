<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Community\Domain\Comment;
use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Community\Domain\CommentRepository;
use CeliaCity\Community\Domain\ModerationStatus;
use CeliaCity\Community\Domain\Rating;
use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\TenantMembership;
use CeliaCity\Identity\Domain\TenantRole;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Application\Clock;
use CeliaCity\Shared\Application\HtmlSanitizer;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use Illuminate\Database\Seeder;
use RuntimeException;

class MacaelTenantSeeder extends Seeder
{
    public const string TENANT_SLUG = 'macael';

    private const array FEATURED_SLUGS = [
        'fuentes-de-los-leones-plaza-de-la-constitucion',
        'centro-de-interpretacion-del-marmol',
        'el-mortero-mas-grande-del-mundo',
    ];

    public function run(
        TenantRepository $tenants,
        CategoryRepository $categories,
        PlaceRepository $places,
        MembershipRepository $memberships,
        CommentRepository $comments,
        HtmlSanitizer $sanitizer,
        IdGenerator $ids,
        Clock $clock,
    ): void {
        $tenantSlug = Slug::fromString(self::TENANT_SLUG);
        $existingTenant = $tenants->findActiveBySlug($tenantSlug);
        $tenantId = $existingTenant?->id ?? TenantId::fromString($ids->next());

        $baseSettings = new TenantSettings(
            shortDescription: 'Villa almeriense mundialmente conocida por sus canteras de mármol blanco, sus monumentos escultóricos y su tradición artesanal.',
            longDescription: 'Enclavada en el corazón de la Sierra de los Filabres y el Valle del Almanzora, Macael combina una industria viva del mármol con un rico casco urbano lleno de plazas, esculturas, miradores y una sólida oferta gastronómica.',
            history: 'La historia de Macael está ligada desde la Antigüedad a la extracción y talla de su célebre mármol blanco, empleado en obras emblemáticas como la Alhambra de Granada o la Mezquita de Córdoba. Sus calles conservan porches de origen andalusí, la torre mudéjar de la Iglesia Parroquial de Santa María del Rosario (1609) y el testimonio de siglos de oficio cantero recogido en el Centro de Interpretación del Mármol.',
            contactEmail: EmailAddress::fromString('info@macael.example'),
            mapCenterLat: 37.332719,
            mapCenterLng: -2.304780,
            mapZoom: 15,
            commentModeration: true,
            seoTitle: 'Macael — Villa del Mármol Blanco | CeliaCity',
            seoDescription: 'Explora Macael (Almería): Fuente de los Leones, Centro de Interpretación del Mármol, miradores, canteras y hostelería.',
            ownerName: 'Ayuntamiento de Macael',
            featuredPlaceIds: $existingTenant?->settings->featuredPlaceIds ?? [],
        );

        $tenant = new Tenant(
            id: $tenantId,
            slug: $tenantSlug,
            customDomain: null,
            name: 'Macael',
            tagline: 'Villa del Mármol Blanco',
            status: TenantStatus::Active,
            theme: ThemeKey::Atlas,
            settings: $baseSettings,
        );
        $tenants->save($tenant);

        $categoryMap = $this->seedCategories($categories, $ids, $tenantId);
        $placeIdBySlug = $this->seedPlaces($places, $sanitizer, $ids, $tenantId, $categoryMap);

        $featuredPlaceIds = [];
        foreach (self::FEATURED_SLUGS as $slug) {
            if (isset($placeIdBySlug[$slug])) {
                $featuredPlaceIds[] = $placeIdBySlug[$slug]->value();
            }
        }

        $tenants->save(new Tenant(
            id: $tenantId,
            slug: $tenantSlug,
            customDomain: null,
            name: 'Macael',
            tagline: 'Villa del Mármol Blanco',
            status: TenantStatus::Active,
            theme: ThemeKey::Atlas,
            settings: new TenantSettings(
                shortDescription: $baseSettings->shortDescription,
                longDescription: $baseSettings->longDescription,
                history: $baseSettings->history,
                contactEmail: $baseSettings->contactEmail,
                mapCenterLat: $baseSettings->mapCenterLat,
                mapCenterLng: $baseSettings->mapCenterLng,
                mapZoom: $baseSettings->mapZoom,
                commentModeration: $baseSettings->commentModeration,
                seoTitle: $baseSettings->seoTitle,
                seoDescription: $baseSettings->seoDescription,
                ownerName: $baseSettings->ownerName,
                featuredPlaceIds: $featuredPlaceIds,
            ),
        ));

        $adminUser = $this->requireUser(DemoUsersSeeder::MACAEL_ADMIN_EMAIL);
        $editorUser = $this->requireUser(DemoUsersSeeder::MACAEL_EDITOR_EMAIL);
        $visitorUser = $this->requireUser(DemoUsersSeeder::VISITOR_EMAIL);

        $memberships->save(new TenantMembership($tenantId, UserId::fromString($adminUser->id), TenantRole::TenantAdmin));
        $memberships->save(new TenantMembership($tenantId, UserId::fromString($editorUser->id), TenantRole::Editor));
        $memberships->save(new TenantMembership($tenantId, UserId::fromString($visitorUser->id), TenantRole::Member));

        $this->seedComments(
            comments: $comments,
            ids: $ids,
            clock: $clock,
            tenantId: $tenantId,
            placeIdBySlug: $placeIdBySlug,
            visitorId: UserId::fromString($visitorUser->id),
            moderatorId: UserId::fromString($adminUser->id),
        );
    }

    /**
     * @return array<int, CategoryId>
     */
    private function seedCategories(CategoryRepository $categories, IdGenerator $ids, TenantId $tenantId): array
    {
        /** @var array<int, array{name: string, icon: string, sort: int}> $definitions */
        $definitions = [
            1 => ['name' => 'Monumentos', 'icon' => 'landmark', 'sort' => 1],
            2 => ['name' => 'Hostelería', 'icon' => 'utensils', 'sort' => 2],
            3 => ['name' => 'Servicios', 'icon' => 'building-2', 'sort' => 3],
            4 => ['name' => 'Guía', 'icon' => 'compass', 'sort' => 4],
        ];

        $map = [];
        foreach ($definitions as $legacyKey => $definition) {
            $slug = Slug::fromText($definition['name']);
            $existing = $categories->findBySlug($tenantId, $slug);
            $id = $existing?->id ?? CategoryId::fromString($ids->next());

            $categories->save(new Category(
                id: $id,
                tenantId: $tenantId,
                slug: $slug,
                name: $definition['name'],
                icon: $definition['icon'],
                sortOrder: $definition['sort'],
            ));

            $map[$legacyKey] = $id;
        }

        return $map;
    }

    /**
     * @param  array<int, CategoryId>  $categoryMap
     * @return array<string, PlaceId>
     */
    private function seedPlaces(
        PlaceRepository $places,
        HtmlSanitizer $sanitizer,
        IdGenerator $ids,
        TenantId $tenantId,
        array $categoryMap,
    ): array {
        $featuredLookup = array_fill_keys(self::FEATURED_SLUGS, true);
        $placeIdBySlug = [];

        foreach ($this->placeDefinitions() as $index => $definition) {
            $slug = Slug::fromString($definition['slug']);
            $existing = $places->findBySlug($tenantId, $slug);
            $id = $existing?->id ?? PlaceId::fromString($ids->next());

            $categoryIds = [];
            foreach ($definition['categories'] as $legacyCategoryKey) {
                if (isset($categoryMap[$legacyCategoryKey])) {
                    $categoryIds[] = $categoryMap[$legacyCategoryKey];
                }
            }

            $places->save(new Place(
                id: $id,
                tenantId: $tenantId,
                slug: $slug,
                name: $definition['name'],
                summary: $this->buildSummary($definition['text']),
                descriptionHtml: $this->formatDescriptionHtml($sanitizer, $definition['text']),
                coordinates: new Coordinates($definition['lat'], $definition['lng']),
                phone: $definition['phone'],
                address: null,
                website: null,
                isFeatured: isset($featuredLookup[$definition['slug']]),
                status: PlaceStatus::Published,
                sortOrder: $index + 1,
                categoryIds: $categoryIds,
            ));

            $placeIdBySlug[$definition['slug']] = $id;
        }

        return $placeIdBySlug;
    }

    /**
     * @param  array<string, PlaceId>  $placeIdBySlug
     */
    private function seedComments(
        CommentRepository $comments,
        IdGenerator $ids,
        Clock $clock,
        TenantId $tenantId,
        array $placeIdBySlug,
        UserId $visitorId,
        UserId $moderatorId,
    ): void {
        $samples = [
            [
                'slug' => 'fuentes-de-los-leones-plaza-de-la-constitucion',
                'rating' => 5,
                'body' => 'La réplica en mármol blanco Macael es espectacular y da mucha vida a la Plaza de la Constitución.',
            ],
            [
                'slug' => 'centro-de-interpretacion-del-marmol',
                'rating' => 5,
                'body' => 'Muy didáctico y completo para conocer los siglos de historia y el oficio artesanal del mármol en el Valle del Almanzora.',
            ],
        ];

        $now = $clock->now();

        foreach ($samples as $sample) {
            $placeId = $placeIdBySlug[$sample['slug']] ?? null;
            if ($placeId === null) {
                continue;
            }

            $alreadyExists = false;
            foreach ($comments->listApprovedForPlace($tenantId, $placeId) as $view) {
                if ($view->comment->userId->equals($visitorId) && $view->comment->body === $sample['body']) {
                    $alreadyExists = true;
                    break;
                }
            }

            if ($alreadyExists) {
                continue;
            }

            $comments->save(new Comment(
                id: CommentId::fromString($ids->next()),
                tenantId: $tenantId,
                placeId: $placeId,
                userId: $visitorId,
                rating: Rating::fromInt($sample['rating']),
                body: $sample['body'],
                status: ModerationStatus::Approved,
                moderatedBy: $moderatorId,
                moderatedAt: $now,
                createdAt: $now,
            ));
        }
    }

    private function formatDescriptionHtml(HtmlSanitizer $sanitizer, string $plainText): string
    {
        $paragraphs = preg_split('/\R\s*\R+/u', trim($plainText)) ?: [];
        $htmlParts = [];

        foreach ($paragraphs as $paragraph) {
            $clean = preg_replace('/\s+/u', ' ', trim($paragraph)) ?? '';
            if ($clean !== '') {
                $htmlParts[] = '<p>'.e($clean).'</p>';
            }
        }

        return $sanitizer->sanitize(implode("\n", $htmlParts));
    }

    private function buildSummary(string $plainText): string
    {
        $paragraphs = preg_split('/\R\s*\R+/u', trim($plainText)) ?: [];
        $first = $paragraphs[0] ?? $plainText;
        $normalized = preg_replace('/\s+/u', ' ', trim($first)) ?? '';

        if (mb_strlen($normalized) <= 320) {
            return $normalized;
        }

        $truncated = mb_substr($normalized, 0, 317);
        $lastSpace = mb_strrpos($truncated, ' ');
        if ($lastSpace !== false && $lastSpace > 200) {
            $truncated = mb_substr($truncated, 0, $lastSpace);
        }

        return rtrim($truncated, " \t\n\r\0\x0B.,;:").'...';
    }

    private function requireUser(string $email): User
    {
        $user = User::query()->where('email', $email)->first();
        if (! $user instanceof User) {
            throw new RuntimeException(sprintf('Required demo user "%s" not found. Run DemoUsersSeeder first.', $email));
        }

        return $user;
    }

    /**
     * @return list<array{name: string, slug: string, lat: float, lng: float, phone: ?string, categories: list<int>, text: string}>
     */
    private function placeDefinitions(): array
    {
        return [
            [
                'name' => 'Fuentes de los Leones - Plaza de la Constitución',
                'slug' => 'fuentes-de-los-leones-plaza-de-la-constitucion',
                'lat' => 37.332719,
                'lng' => -2.304780,
                'phone' => null,
                'categories' => [1, 4],
                'text' => <<<'TEXT'
Es la plaza más destacada de la Villa de Macael, construida en 1980 y reformada en 2015, situada en el centro del pueblo. Resaltan las diversas casas señoriales de principios de siglo y el Ayuntamiento Viejo con su escudo nobiliario en la fachada principal.

Desde el día 13 de junio de 2015 cuenta en su extremo norte con una réplica exacta de la Fuente de los Leones de la Alhambra de Granada, tallada en mármol blanco Macael por artesanos del municipio.
TEXT,
            ],
            [
                'name' => 'Centro de Interpretación del Mármol',
                'slug' => 'centro-de-interpretacion-del-marmol',
                'lat' => 37.333676,
                'lng' => -2.303050,
                'phone' => '950128916',
                'categories' => [1, 4],
                'text' => <<<'TEXT'
El Centro de Interpretación del Mármol de Macael cuenta con una superficie de 250 m2 donde se hace un recorrido por la historia de Macael hasta nuestros días: una industria viva con más de 25 siglos de historia.

En su interior podemos encontrar 22 paneles informativos en inglés y español, herramientas antiguas, piezas arqueológicas, maquetas, fotografías, un espacio dedicado a la geología de la zona, aspectos de la restauración ecológica-paisajística de las escombreras y una réplica de dos de los leones del Patio de los Leones de la Alhambra. Dispone de sala de vídeo y una pequeña tienda de artículos de mármol.

Las visitas al centro son autoguiadas y cuentan con explicación de guía para grupos mínimos de 15 personas. Desde el mismo centro se organizan visitas guiadas a las canteras y talleres de artesanía.
TEXT,
            ],
            [
                'name' => 'El Mortero más Grande del Mundo',
                'slug' => 'el-mortero-mas-grande-del-mundo',
                'lat' => 37.335494,
                'lng' => -2.301543,
                'phone' => null,
                'categories' => [1, 4],
                'text' => <<<'TEXT'
Monumental pieza de 50.000 kilos de mármol Blanco Macael que se sostiene sobre una lámina de mármol blanco entre la Avenida Andalucía y la Avenida de Ronda. Imita a la perfección un mortero clásico, cuya mano está realizada en mármol Amarillo Macael.

En su elaboración participaron empresas locales que cedieron el material, y fue esculpida por Arriaga Artesanos del Mármol. La obra está valorada en cerca de 300.000 euros.
TEXT,
            ],
            [
                'name' => 'Monumento a la Virgen del Rosario',
                'slug' => 'monumento-a-la-virgen-del-rosario',
                'lat' => 37.332527,
                'lng' => -2.304583,
                'phone' => null,
                'categories' => [1, 4],
                'text' => 'Monumento a la Virgen del Rosario, patrona de Macael, realizado en azulejos sevillanos y enmarcado en un friso de mármol blanco. Ubicado junto a la iglesia.',
            ],
            [
                'name' => 'Monumento Cantera Alma',
                'slug' => 'monumento-cantera-alma',
                'lat' => 37.332579,
                'lng' => -2.304061,
                'phone' => null,
                'categories' => [1, 4],
                'text' => 'Monumento modernista realizado en mármol Blanco, Gris y Amarillo Macael por artesanos del municipio. Ubicado en pleno centro de la localidad, en la Calle Placetas, representa la salida del mármol de las entrañas de la naturaleza y su ofrecimiento al pueblo de Macael.',
            ],
            [
                'name' => 'Monumento Entrada de Macael',
                'slug' => 'monumento-entrada-de-macael',
                'lat' => 37.340184,
                'lng' => -2.296529,
                'phone' => null,
                'categories' => [1, 4],
                'text' => 'Monumento de grandes dimensiones con el nombre y escudo del municipio situado en el acceso sur para dar la bienvenida a los visitantes. Está realizado en Blanco, Gris y Amarillo Macael, los tres colores característicos de su sierra.',
            ],
            [
                'name' => 'Monumento al Cantero',
                'slug' => 'monumento-al-cantero',
                'lat' => 37.334551,
                'lng' => -2.301881,
                'phone' => null,
                'categories' => [1, 4],
                'text' => 'Ascendiendo por la calle García Lorca y tras dejar la plaza Almería nos encontramos con el Monumento al Cantero. Escultura conmemorativa esculpida sobre una masa de mármol blanco que representa el busto de un trabajador de la sierra.',
            ],
            [
                'name' => 'Mirador de la Virgen del Rosario',
                'slug' => 'mirador-de-la-virgen-del-rosario',
                'lat' => 37.335575,
                'lng' => -2.299744,
                'phone' => null,
                'categories' => [1, 4],
                'text' => <<<'TEXT'
Se sitúa en la cima de un pequeño montículo coronado por la escultura de la Virgen del Rosario, de unos 3 metros de altura, realizada por José Sabiote Fernández en mármol blanco de Macael. Ofrece espectaculares vistas de Macael, el Valle del Almanzora, la Sierra de los Filabres y las Sierras de María y Los Vélez.

El camino de acceso y la explanada fueron realizados por los propios vecinos. La subida serpentea entre romero y tomillo con bancos y esculturas a lo largo del recorrido.
TEXT,
            ],
            [
                'name' => 'Mirador de las Canteras',
                'slug' => 'mirador-de-las-canteras',
                'lat' => 37.305460,
                'lng' => -2.285266,
                'phone' => null,
                'categories' => [1],
                'text' => 'Mirador de las Canteras impulsado por el Ayuntamiento de Macael y la Mancomunidad de Municipios Valle del Almanzora para contemplar el impresionante paisaje de extracción del mármol.',
            ],
            [
                'name' => 'Calles y Porches',
                'slug' => 'calles-y-porches',
                'lat' => 37.333228,
                'lng' => -2.305022,
                'phone' => null,
                'categories' => [1, 4],
                'text' => <<<'TEXT'
En los barrios más ancestrales de Macael se conservan pequeños porches y callejones estrechos y sinuosos que evocan el pasado andalusí del municipio.

La calle Porche es la más antigua y típica, conservando su cubierta original de pizarra soportada por maderos de pino carrasco. El más utilizado y largo es el porche de la calle Picasso, cubierto con bóveda de medio cañón, que da acceso al Ayuntamiento.
TEXT,
            ],
            [
                'name' => 'Iglesia Parroquial Santa María del Rosario',
                'slug' => 'iglesia-parroquial-santa-maria-del-rosario',
                'lat' => 37.332591,
                'lng' => -2.304357,
                'phone' => '950445211',
                'categories' => [1, 4],
                'text' => <<<'TEXT'
Inaugurada en 1609 en estilo mudéjar por encargo del obispo de Almería fray Juan de Portocarrero, conserva de aquella época la torre y el escudo episcopal. La torre está coronada por el campanario con cubierta a cuatro aguas y artesonado interior de madera.

El espacio interior presenta una sola nave diáfana con portadas laterales tras la restauración de 1992, en la que se colocó el Altar Mayor en la cabecera principal. Este luce una notable decoración marmórea tallada por los artesanos Hijos de José Sabiote Navarro.

Entre su patrimonio destacan las tallas del Cristo Yacente y el Niño que sustenta la Virgen del Rosario (ambas del siglo XVII), así como un óleo de la Purísima Concepción atribuido a la escuela de Juan de Juanes.
TEXT,
            ],
            [
                'name' => 'Las Canteras',
                'slug' => 'las-canteras',
                'lat' => 37.305466,
                'lng' => -2.279304,
                'phone' => null,
                'categories' => [1, 4],
                'text' => 'Macael y su zona de influencia, en el corazón de la Sierra de los Filabres, constituyen uno de los principales sistemas productivos especializados en la extracción y transformación del mármol y rocas afines en Andalucía.',
            ],
            [
                'name' => 'Bar la Plaza',
                'slug' => 'bar-la-plaza',
                'lat' => 37.332412,
                'lng' => -2.304413,
                'phone' => null,
                'categories' => [2],
                'text' => <<<'TEXT'
Horario: de 10:00 a cierre. Cerrado lunes por la mañana y abierto por la tarde.

Ofrece carne a la brasa, pizzas caseras en horno de leña, patatas bravas y comidas caseras como puchero de trigo, gachas torcidas, fabada y migas, además de pescado y marisco variado.

Los domingos prepara arroz con habichuelas, surtido de brochetas, pisto casero, cherigans y tostadas de ahumados, y en Navidad dulces tradicionales como roscos de anís y mantecados caseros.
TEXT,
            ],
            [
                'name' => 'Bar la Higuera',
                'slug' => 'bar-la-higuera',
                'lat' => 37.332318,
                'lng' => -2.300643,
                'phone' => null,
                'categories' => [2],
                'text' => 'Capacidad aproximada: 180 personas. Horario: lunes a sábado de 06:15 a cierre; domingos de 07:00 a 12:00. Especialidad en tapas caseras variadas y menú de lunes a viernes.',
            ],
            [
                'name' => 'Taberna McCoy',
                'slug' => 'taberna-mccoy',
                'lat' => 37.333968,
                'lng' => -2.302276,
                'phone' => null,
                'categories' => [2],
                'text' => 'Local decorado en madera y antigüedades al estilo de una taberna irlandesa, con amplia variedad de tapas. Capacidad: 89 personas. Abierto de martes a viernes de 09:00 a 17:00 y de 19:00 a cierre; fines de semana y festivos todo el día.',
            ],
            [
                'name' => 'Bar la Bodeguilla',
                'slug' => 'bar-la-bodeguilla',
                'lat' => 37.329849,
                'lng' => -2.303281,
                'phone' => null,
                'categories' => [2],
                'text' => 'Capacidad: 50 personas. Horario: lunes a sábado de 08:00 a cierre. Especialidad en tapas variadas como careta en salsa, caracoles y riñones a la plancha.',
            ],
            [
                'name' => 'Cafetería Bulevar',
                'slug' => 'cafeteria-bulevar',
                'lat' => 37.330221,
                'lng' => -2.307045,
                'phone' => null,
                'categories' => [2],
                'text' => 'Cafetería en Macael. Horario: lunes a sábado de 08:15 a 24:00. Domingos cerrado.',
            ],
            [
                'name' => 'Heladería Martínez',
                'slug' => 'heladeria-martinez',
                'lat' => 37.3329431,
                'lng' => -2.3042694,
                'phone' => '950128177',
                'categories' => [2],
                'text' => 'Heladería de los hermanos Martínez, sirviendo helados artesanales en Macael durante generaciones.',
            ],
            [
                'name' => 'Hotel Cero Ocho',
                'slug' => 'hotel-cero-ocho',
                'lat' => 37.3383538,
                'lng' => -2.3014490,
                'phone' => null,
                'categories' => [3],
                'text' => 'Alojamiento con wifi gratuito, aire acondicionado y baño privado en todas sus habitaciones, decoradas con sencillez y calidez.',
            ],
            [
                'name' => 'Restaurante Los Membrives',
                'slug' => 'restaurante-los-membrives',
                'lat' => 37.3364444,
                'lng' => -2.3006126,
                'phone' => '950128491',
                'categories' => [2],
                'text' => 'Restaurante especializado en cocina tradicional y celebración de eventos, bodas, comuniones, bautizos y reuniones de empresa. Horario habitual: lunes a domingo de 08:30 a 00:00.',
            ],
            [
                'name' => 'Bar Restaurante las Piscinas',
                'slug' => 'bar-restaurante-las-piscinas',
                'lat' => 37.3383831,
                'lng' => -2.3012147,
                'phone' => null,
                'categories' => [2],
                'text' => 'Restaurante ubicado en el recinto municipal de la piscina de Macael, con una amplia variedad de platos en su carta.',
            ],
            [
                'name' => 'Pizzería Francis',
                'slug' => 'pizzeria-francis',
                'lat' => 37.326985,
                'lng' => -2.304592,
                'phone' => null,
                'categories' => [2],
                'text' => 'Pizzería y establecimiento de hostelería en Macael con oferta variada para comer en el local o recoger.',
            ],
            [
                'name' => 'Restaurante las Carmelas',
                'slug' => 'restaurante-las-carmelas',
                'lat' => 37.335723,
                'lng' => -2.291574,
                'phone' => null,
                'categories' => [2],
                'text' => 'Capacidad: 100 personas. Horario: lunes a domingo de 07:00 a cierre. Especialidad en menú diario.',
            ],
            [
                'name' => 'Bocatería-Cafetería Calle Larga',
                'slug' => 'bocateria-cafeteria-calle-larga',
                'lat' => 37.333699,
                'lng' => -2.303320,
                'phone' => null,
                'categories' => [2],
                'text' => 'Capacidad: 60 personas. Horario: lunes a viernes de 09:00 a 13:00 y de 17:00 a 24:00; sábados y domingos de 09:00 a 24:00. Especialidad en bocadillos XXXL, roscas, patatas, menús infantiles y copas.',
            ],
            [
                'name' => 'Escuela Restaurante las Canteras',
                'slug' => 'escuela-restaurante-las-canteras',
                'lat' => 37.3024539,
                'lng' => -2.2802427,
                'phone' => null,
                'categories' => [2],
                'text' => <<<'TEXT'
Escuela de gastronomía en Macael con local climatizado y medios audiovisuales para celebraciones y encuentros de empresa, uniendo restauración y formación de nuevos profesionales.

Capacidad: 250 a 300 personas. Horario: lunes a viernes de 09:00 a 17:00; sábado cerrado (salvo reservas); domingo de 11:00 a cierre. Especialidad: celebraciones y menú diario.
TEXT,
            ],
            [
                'name' => 'Restaurante El Torero',
                'slug' => 'restaurante-el-torero',
                'lat' => 37.3346383,
                'lng' => -2.2877543,
                'phone' => null,
                'categories' => [2],
                'text' => <<<'TEXT'
Restaurante en Macael con tapas destacadas como saquito de salmón y mango, tosta de secreto con cebolla caramelizada y solomillo con huevo de codorniz.

Capacidad: 100 personas. Horario: lunes a sábado de 07:00 a cierre; domingo descanso. Desayunos, comidas, tapas variadas y wifi gratuito.
TEXT,
            ],
            [
                'name' => 'Consigliere',
                'slug' => 'consigliere',
                'lat' => 37.3349326,
                'lng' => -2.3014499,
                'phone' => null,
                'categories' => [2],
                'text' => 'Espacio de combinados y coctelería en Macael centrado en la calidad del producto y un servicio cuidado.',
            ],
            [
                'name' => 'Autoreparaciones Juan Aránega Pastor',
                'slug' => 'autoreparaciones-juan-aranega-pastor',
                'lat' => 37.3317410,
                'lng' => -2.3004400,
                'phone' => null,
                'categories' => [3],
                'text' => 'Taller mecánico en Macael. Horario: lunes a viernes de 10:00 a 14:00 y de 17:00 a 20:00. Atención con cita previa.',
            ],
            [
                'name' => 'Salón de Estética y Peluquería Asmae',
                'slug' => 'salon-de-estetica-peluqueria-asmae',
                'lat' => 37.3324085,
                'lng' => -2.3046746,
                'phone' => null,
                'categories' => [3],
                'text' => 'Servicios de estética y peluquería en Macael. Horario: lunes a viernes de 09:30 a 14:00 y de 16:00 a 18:00.',
            ],
            [
                'name' => 'Admon. de Loterías Nº 2 Ntra. Sra. del Rosario',
                'slug' => 'admon-de-loterias-no-2-ntra-sra-del-rosario',
                'lat' => 37.3324085,
                'lng' => -2.3046746,
                'phone' => null,
                'categories' => [3],
                'text' => 'Administración de Loterías Nº 2 en Macael. Horario: lunes a viernes de 09:00 a 14:00 y de 17:00 a 20:00.',
            ],
            [
                'name' => 'Estación de Servicio Ntra. Sra. del Rosario',
                'slug' => 'estacion-de-servicio-ntra-sra-del-rosario',
                'lat' => 37.3332200,
                'lng' => -2.2988719,
                'phone' => null,
                'categories' => [3],
                'text' => 'Estación de servicio en Macael. Horario: lunes a viernes de 07:00 a 00:00.',
            ],
        ];
    }
}
