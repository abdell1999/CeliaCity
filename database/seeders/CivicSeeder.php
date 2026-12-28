<?php

declare(strict_types=1);

namespace Database\Seeders;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\TenantRepository;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CivicSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = app(TenantRepository::class);

        $data = [
            'macael' => [
                'announcements' => [
                    [
                        'title' => 'Horario de invierno del Centro de Interpretación del Mármol',
                        'body' => 'El centro abre de martes a domingo en horario de mañana. Se recomienda reservar visita para grupos.',
                        'severity' => 'info',
                        'is_pinned' => true,
                    ],
                ],
                'events' => [
                    [
                        'slug' => 'ruta-guiada-marmol-blanco',
                        'title' => 'Visita guiada: Cultura del Mármol Blanco',
                        'summary' => 'Recorrido comentado por la Plaza de la Constitución, el Mortero y el mirador de las canteras.',
                        'location_name' => 'Plaza de la Constitución',
                        'days_ahead' => 14,
                    ],
                    [
                        'slug' => 'mercadillo-semanal-macael',
                        'title' => 'Mercadillo semanal de Macael',
                        'summary' => 'Puestos de productos locales, fruta de temporada, artesanía y textil.',
                        'location_name' => 'Avenida de Andalucía',
                        'days_ahead' => 7,
                    ],
                ],
            ],
            'purullena' => [
                'announcements' => [
                    [
                        'title' => 'Mantenimiento de alumbrado en la zona de cuevas',
                        'body' => 'Durante los próximos días se realizarán tareas de mejora de eficiencia energética en distintos miradores del municipio.',
                        'severity' => 'warning',
                        'is_pinned' => true,
                    ],
                ],
                'events' => [
                    [
                        'slug' => 'jornada-ceramica-purullena',
                        'title' => 'Jornada de cerámica tradicional de Purullena',
                        'summary' => 'Demostraciones en vivo de alfarería local y exposición de piezas inspiradas en la Cuesta del Negro.',
                        'location_name' => 'Entorno Cueva-Museo',
                        'days_ahead' => 18,
                    ],
                    [
                        'slug' => 'paseo-atardecer-badlands',
                        'title' => 'Paseo fotográfico por los badlands al atardecer',
                        'summary' => 'Salida popular apta para todos los públicos por los miradores naturales del término municipal.',
                        'location_name' => 'Plaza del Ayuntamiento',
                        'days_ahead' => 10,
                    ],
                ],
            ],
        ];

        foreach ($data as $slug => $block) {
            $tenant = $tenants->findActiveBySlug(Slug::fromString($slug));
            if ($tenant === null) {
                continue;
            }

            foreach ($block['announcements'] as $ann) {
                $exists = DB::table('announcements')
                    ->where('tenant_id', $tenant->id->value())
                    ->where('title', $ann['title'])
                    ->exists();
                if (! $exists) {
                    DB::table('announcements')->insert([
                        'id' => (string) Str::uuid7(),
                        'tenant_id' => $tenant->id->value(),
                        'title' => $ann['title'],
                        'body' => $ann['body'],
                        'severity' => $ann['severity'],
                        'is_pinned' => $ann['is_pinned'],
                        'is_published' => true,
                        'expires_at' => now()->addMonths(3),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            foreach ($block['events'] as $ev) {
                $exists = DB::table('events')
                    ->where('tenant_id', $tenant->id->value())
                    ->where('slug', $ev['slug'])
                    ->exists();
                if (! $exists) {
                    $start = now()->addDays($ev['days_ahead'])->setTime(10, 30);
                    DB::table('events')->insert([
                        'id' => (string) Str::uuid7(),
                        'tenant_id' => $tenant->id->value(),
                        'place_id' => null,
                        'slug' => $ev['slug'],
                        'title' => $ev['title'],
                        'summary' => $ev['summary'],
                        'location_name' => $ev['location_name'],
                        'starts_at' => $start,
                        'ends_at' => (clone $start)->addHours(2),
                        'is_published' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }
}
