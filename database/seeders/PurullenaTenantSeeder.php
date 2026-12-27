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

class PurullenaTenantSeeder extends Seeder
{
    public const string TENANT_SLUG = 'purullena';

    private const array FEATURED_SLUGS = [
        'cuesta-del-negro',
        'iglesia-parroquial-de-san-martin',
        'cueva-museo-la-inmaculada',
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
            shortDescription: 'Municipio troglodita de la comarca de Guadix, célebre por sus casas cueva, su cerámica tradicional y su paisaje de badlands.',
            longDescription: 'Purullena se sitúa en el corazón de la comarca de Guadix, en la provincia de Granada, rodeada de cárcavas arcillosas y miradores naturales. Su identidad une el hábitat en cueva, el legado argárico y andalusí, la artesanía cerámica y una hospitalidad cercana.',
            history: 'El término municipal conserva huellas continuas desde la Edad del Bronce en el yacimiento argárico de la Cuesta del Negro. Tras el paso de íberos y romanos, la época andalusí dejó fortificaciones como la Torre Al-Magruz y el Castillo de Luchena. En el siglo XVI se levantó la Iglesia Parroquial de San Martín, y durante los siglos posteriores la población excavó y consolidó sus características casas cueva, dando forma a uno de los mayores conjuntos trogloditas de la provincia.',
            contactEmail: EmailAddress::fromString('info@purullena.example'),
            mapCenterLat: 37.317653,
            mapCenterLng: -3.1896225,
            mapZoom: 14,
            commentModeration: true,
            seoTitle: 'Purullena — Patrimonio, cuevas y turismo | CeliaCity',
            seoDescription: 'Descubre Purullena (Granada): Cuesta del Negro, Iglesia de San Martín, casas cueva, servicios y hostelería local.',
            ownerName: 'Ayuntamiento de Purullena',
            featuredPlaceIds: $existingTenant?->settings->featuredPlaceIds ?? [],
        );

        $tenant = new Tenant(
            id: $tenantId,
            slug: $tenantSlug,
            customDomain: null,
            name: 'Purullena',
            tagline: 'Tierras de badlands, casas cueva y cerámica',
            status: TenantStatus::Active,
            theme: ThemeKey::Patrimonio,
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
            name: 'Purullena',
            tagline: 'Tierras de badlands, casas cueva y cerámica',
            status: TenantStatus::Active,
            theme: ThemeKey::Patrimonio,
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

        $adminUser = $this->requireUser(DemoUsersSeeder::PURULLENA_ADMIN_EMAIL);
        $visitorUser = $this->requireUser(DemoUsersSeeder::VISITOR_EMAIL);

        $memberships->save(new TenantMembership($tenantId, UserId::fromString($adminUser->id), TenantRole::TenantAdmin));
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
                phone: null,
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
                'slug' => 'cuesta-del-negro',
                'rating' => 5,
                'body' => 'Impresionante enclave argárico con unas vistas privilegiadas de los badlands entre Darro y Purullena.',
            ],
            [
                'slug' => 'cueva-museo-la-inmaculada',
                'rating' => 5,
                'body' => 'Una visita imprescindible para comprender la vida tradicional en las casas cueva de la comarca de Guadix.',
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
     * @return list<array{name: string, slug: string, lat: float, lng: float, categories: list<int>, text: string}>
     */
    private function placeDefinitions(): array
    {
        return [
            [
                'name' => 'Cuesta del Negro',
                'slug' => 'cuesta-del-negro',
                'lat' => 37.3360835,
                'lng' => -3.2365398,
                'categories' => [1, 4],
                'text' => <<<'TEXT'
La Cuesta del Negro se sitúa entre cerros y laderas que se intercalan con barrancos y quebrados los cuales conforman una defensa natural estratégica. Además está próximo a recursos esenciales como agua, tierra fértil y planicies para el ganado.

En este punto geográfico se ubica el poblado argárico de la Cuesta del Negro, el cual data de entre 1950-1500 AC. Tras un breve abandono vuelve a ser ocupado en el Bronce Tardío, en el que se verifica una reocupación con cabañas de suelo rectangular y nueva cerámica de tipo Cogotas con decoración boquique.

El conocimiento de la cronología y secuencia de este yacimiento se convirtió en los objetivos fundamentales del trabajo realizado por el Departamento de Prehistoria de la Universidad de Granada en 1971 y 1972. Organizados según el planteamiento de las zonas en las que se dividía el pueblo según su topografía, los resultados que se revelaron fueron satisfactorios, ya que en aquellas zonas de menor altura que se identificaron con las áreas habitadas del poblado (zonas A, B, C, D y E) se documentaron enterramientos argáricos, a diferencia de la parte más alta del asentamiento (zonas F y G) donde se ubicaron estructuras defensivas pero no enterramientos.

En el interior de las viviendas, como en el resto de yacimientos de la cultura de El Argar, aparecen sepulturas, habiéndose excavado un total de treinta y seis enterramientos, la mayoría con enterramientos individuales en posición fetal, aunque algunas sepulturas son dobles. De todas ellas, sólo dos se presentan en urnas, a diferencia del resto que corresponden a enterramientos tipo fosa con cueva lateral. Además, acompañando al entierro, que en ocasiones se ubicaba sobre una especie de alfombra de esparto, se encontraba el ajuar compuesto por elementos como armas, útiles y ornamentos sobre distintos tipos de soportes, recipientes de cerámica y otros objetos que aparecen en menor número, así como ofrendas de carne.

El yacimiento se encuentra repartido entre los municipios de Darro y Purullena.
TEXT,
            ],
            [
                'name' => 'Iglesia Parroquial de San Martín',
                'slug' => 'iglesia-parroquial-de-san-martin',
                'lat' => 37.317653,
                'lng' => -3.1896225,
                'categories' => [1, 4],
                'text' => <<<'TEXT'
Estructura mudéjar de planta rectangular y una sola nave. Posee un magnífico artesonado, realizado por Baltasar de la Hoya en 1558, y un artístico retablo firmado entre otros por Dionisio de Ávila. La torre, situada a los pies, consta de dos cuerpos de ladrillo además del campanario, rematados por un capitel de hierro de estilo neogótico. La fachada principal tiene arco de medio punto y cornisa.
TEXT,
            ],
            [
                'name' => 'Cueva-Museo "La Inmaculada"',
                'slug' => 'cueva-museo-la-inmaculada',
                'lat' => 37.3165462,
                'lng' => -3.1859825,
                'categories' => [1, 4],
                'text' => <<<'TEXT'
Purullena es conocida como la Ciudad Troglodita, nombre otorgado en los años 60, ya que era un pueblo en el que la única estructura arquitectónica conocida era la iglesia, y toda la población vivía en cuevas. Hoy en día muchas familias siguen disfrutando de esta forma de vivir, siendo el lugar de más concentración de cuevas de la Comarca de Guadix.

Purullena goza de un rico pasado desde la prehistoria a la actualidad. Su ubicación en una encrucijada de caminos natural, además de estar rodeada de importantes sistemas montañosos, hacían que fuese un lugar de paso obligatorio. Tanto las culturas de El Argar, íbera, romana, musulmana, cristiana y actual han convivido con las cuevas de un modo u otro, dejando huella en este lugar.

Esta cueva es un amplio Museo Etnológico, con una variada exposición de utensilios antiguos, herramientas, mobiliario, enseres, objetos curiosos y fotografías recopilados y usados por los pueblos de la Comarca de Guadix.
TEXT,
            ],
            [
                'name' => 'Torre Al-Magruz',
                'slug' => 'torre-al-magruz',
                'lat' => 37.3390065,
                'lng' => -3.2118038,
                'categories' => [1, 4],
                'text' => <<<'TEXT'
Las torres-atalayas que se encuentran en la comarca de Guadix forman parte del sistema defensivo que los árabes implementaron a partir del siglo XIV ante el avance de las tropas cristianas y la pérdida de territorio. La planta de estas fortificaciones solía ser circular y su desarrollo troncónico, aunque aparecen también atalayas de planta cuadrada como la Torre de Culibre.

En el ángulo suroeste de los llanos de Magrú, en Purullena, se encuentra la torre de Al-Magruz, que también tiene otras denominaciones como Atalaya de Magrú y Magruz. La torre de Al-Magruz es de planta circular, de 3,55 metros de diámetro y desarrollo troncocónico. Está construida con calicanto de piedras de tamaño grande y mediano, unidas por argamasa rojiza muy terrosa, sin conservar restos de su repellado exterior.

Solo se conservan algo más de 4 metros de su altura original, correspondientes al tercio inferior macizo. Este tipo de construcción militar solía medir en torno a los 9,5 metros de altura, siendo sus dos tercios inferiores macizos y el tercio superior hueco, albergando una habitación cubierta por una bóveda esférica rebajada. El acceso se realizaba por una puerta-ventana situada a unos 5 metros de altura mediante una escala móvil de cuerdas o madera.
TEXT,
            ],
            [
                'name' => 'Cuevas Al-Magruz',
                'slug' => 'cuevas-al-magruz',
                'lat' => 37.3335643,
                'lng' => -3.2259956,
                'categories' => [1, 4],
                'text' => <<<'TEXT'
En el Centro de Interpretación "Hábitat Troglodita" Almagruz se ofrecen exposiciones, actividades y rutas cuyo objetivo es acercar el mundo científico y patrimonial a todos los públicos.

Sus objetivos principales son aprender a identificar, plantearse y resolver interrogantes relacionados con elementos significativos de su entorno, utilizar estrategias sistemáticas de búsqueda y tratamiento de información, y explorar soluciones que favorezcan el equilibrio ecológico y la conservación del patrimonio cultural.
TEXT,
            ],
            [
                'name' => 'Campo de Tiro con Arco',
                'slug' => 'campo-de-tiro-con-arco',
                'lat' => 37.3213288,
                'lng' => -3.1866393,
                'categories' => [3],
                'text' => <<<'TEXT'
Desde el año 1998 existe en Purullena un Campo de Tiro con Arco, fundado en un principio por un grupo de amigos como entretenimiento.

Debido al gran interés que despertó, se creó una sociedad llamada "Campo de tiro con arco de Purullena". En los primeros momentos sólo había ocho socios fundadores, cifra que con el tiempo se incrementó hasta alcanzar alrededor de 50 a 60 socios. Actualmente es uno de los principales de España y ha acogido ya dos veces el Campeonato Español de Tiro con Arco 3D.
TEXT,
            ],
            [
                'name' => 'Castillo de Luchena',
                'slug' => 'castillo-de-luchena',
                'lat' => 37.3519176,
                'lng' => -3.2000891,
                'categories' => [1, 4],
                'text' => <<<'TEXT'
También conocido como Guadix el Viejo, se localizaba en un cerro situado en la ladera este de los llanos de Magrú, a unos 2.500 metros al oeste de Benalúa de Guadix, sobre el cortijo de Luchena y cerca de la confluencia de los ríos Fardes y Guadix.

Este castillo se compone de dos recintos bien diferenciados. Del exterior sólo quedan restos de murallas de 1,35 metros de espesor y de dos torres en el lado norte, construidas con tapial de tierra pobre en cal. Al oeste, una singular torre de grandes proporciones en forma de V cierra el recinto y defendía la puerta de acceso al conjunto, conservándose parte del camino primitivo.

El recinto principal, situado en la plataforma superior del cerro, tiene un perímetro rectangular con restos de seis torres y sus muros intermedios. En el interior se sitúa un aljibe enterrado construido con muros de hormigón de cal y cubierto con bóveda de mampostería, de 2,40 metros de anchura interior y más de 5 metros de longitud, junto a una edificación rectangular de muros de 0,65 metros de grosor.
TEXT,
            ],
            [
                'name' => 'Teatro Municipal',
                'slug' => 'teatro-municipal',
                'lat' => 37.3145765,
                'lng' => -3.1890351,
                'categories' => [3],
                'text' => <<<'TEXT'
El Teatro Municipal de Purullena cuenta con 790 metros cuadrados, capacidad para 1.200 personas en pie y 346 sentadas, y una entrada de unos 100 metros cuadrados. El escenario tiene 86 metros cuadrados y el edificio dispone además de aseos, taquilla, bar, guardarropa, sala de proyecciones y despacho.
TEXT,
            ],
            [
                'name' => 'Piscina Municipal',
                'slug' => 'piscina-municipal',
                'lat' => 37.31913,
                'lng' => -3.18309,
                'categories' => [3],
                'text' => <<<'TEXT'
Inaugurada en 2010, la Piscina Municipal de Purullena se encuentra en un espacio natural rodeado de pinares. El recinto cuenta con césped artificial, vestuarios y baños públicos, servicio de bar y zona chillout.
TEXT,
            ],
            [
                'name' => 'El Royo Café & Copas',
                'slug' => 'el-royo-cafe-y-copas',
                'lat' => 37.3175707,
                'lng' => -3.1943277,
                'categories' => [2],
                'text' => 'Cafetería y bar de copas en el centro de Purullena, punto de encuentro para disfrutar del ambiente local.',
            ],
            [
                'name' => 'Restaurante Mesón la Taberna',
                'slug' => 'restaurante-meson-la-taberna',
                'lat' => 37.317406,
                'lng' => -3.1929099,
                'categories' => [2],
                'text' => 'Mesón y restaurante en Purullena con propuesta de cocina tradicional y ambiente acogedor.',
            ],
            [
                'name' => 'Hostal-Restaurante Ruta del Sur',
                'slug' => 'hostal-restaurante-ruta-del-sur',
                'lat' => 37.3180833,
                'lng' => -3.1943175,
                'categories' => [2],
                'text' => 'Alojamiento y restaurante situado en Purullena, ideal para visitantes de paso por la comarca de Guadix.',
            ],
            [
                'name' => 'Café Bar Parada',
                'slug' => 'cafe-bar-parada',
                'lat' => 37.3180833,
                'lng' => -3.1943175,
                'categories' => [2],
                'text' => 'Café bar tradicional en Purullena para desayunos, tapas y bebidas durante toda la jornada.',
            ],
            [
                'name' => 'Las Cuatro Hermanas',
                'slug' => 'las-cuatro-hermanas',
                'lat' => 37.3177648,
                'lng' => -3.1938992,
                'categories' => [2],
                'text' => 'Establecimiento de hostelería en Purullena con trato cercano y cocina casera.',
            ],
            [
                'name' => 'Cafetería Fabiola',
                'slug' => 'cafeteria-fabiola',
                'lat' => 37.3166406,
                'lng' => -3.1908579,
                'categories' => [2],
                'text' => 'Cafetería ubicada en el casco urbano de Purullena, ideal para cafés, desayunos y meriendas.',
            ],
            [
                'name' => 'Brothers Café Bar Pub',
                'slug' => 'brothers-cafe-bar-pub',
                'lat' => 37.3173007,
                'lng' => -3.1905241,
                'categories' => [2],
                'text' => 'Café bar y pub en Purullena con ambiente distendido para tardeo y copas.',
            ],
            [
                'name' => 'Pizzería Eclipse',
                'slug' => 'pizzeria-eclipse',
                'lat' => 37.3168394,
                'lng' => -3.1895305,
                'categories' => [2],
                'text' => 'Pizzería en Purullena con carta variada para disfrutar en el local o para llevar.',
            ],
        ];
    }
}
