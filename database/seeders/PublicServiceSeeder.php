<?php

declare(strict_types=1);

namespace Database\Seeders;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\TenantRepository;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PublicServiceSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = app(TenantRepository::class);

        $common = [
            ['name' => 'Emergencias (General)', 'category' => 'emergency', 'phone' => '112', 'address' => null, 'hours' => '24 h', 'sort_order' => 0],
            ['name' => 'Guardia Civil', 'category' => 'emergency', 'phone' => '062', 'address' => null, 'hours' => '24 h', 'sort_order' => 1],
            ['name' => 'Urgencias Sanitarias', 'category' => 'health', 'phone' => '061', 'address' => null, 'hours' => '24 h', 'sort_order' => 2],
        ];

        $perTenant = [
            'macael' => [
                ['name' => 'Ayuntamiento de Macael', 'category' => 'municipal', 'phone' => '950128001', 'address' => 'Plaza de la Constitución, s/n', 'hours' => 'Lun–Vie 09:00–14:00', 'sort_order' => 10],
                ['name' => 'Centro de Interpretación del Mármol', 'category' => 'culture', 'phone' => '950128001', 'address' => 'Calle García Lorca, s/n', 'hours' => 'Mar–Dom 10:00–14:00', 'sort_order' => 20],
            ],
            'purullena' => [
                ['name' => 'Ayuntamiento de Purullena', 'category' => 'municipal', 'phone' => '958690011', 'address' => 'Plaza del Ayuntamiento, 1', 'hours' => 'Lun–Vie 09:00–14:00', 'sort_order' => 10],
                ['name' => 'Biblioteca / Cultura Municipal', 'category' => 'culture', 'phone' => null, 'address' => 'Casco urbano de Purullena', 'hours' => 'Consultar en el ayuntamiento', 'sort_order' => 20],
            ],
        ];

        foreach ($perTenant as $slug => $rows) {
            $tenant = $tenants->findActiveBySlug(Slug::fromString($slug));
            if ($tenant === null) {
                continue;
            }

            foreach ([...$common, ...$rows] as $item) {
                $exists = DB::table('public_services')
                    ->where('tenant_id', $tenant->id->value())
                    ->where('name', $item['name'])
                    ->exists();
                if (! $exists) {
                    DB::table('public_services')->insert([
                        'id' => (string) Str::uuid7(),
                        'tenant_id' => $tenant->id->value(),
                        'name' => $item['name'],
                        'category' => $item['category'],
                        'phone' => $item['phone'],
                        'address' => $item['address'],
                        'hours' => $item['hours'],
                        'sort_order' => $item['sort_order'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }
}
