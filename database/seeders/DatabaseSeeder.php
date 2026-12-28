<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DemoUsersSeeder::class,
            PurullenaTenantSeeder::class,
            MacaelTenantSeeder::class,
            ItinerariesSeeder::class,
            CivicSeeder::class,
            PublicServiceSeeder::class,
        ]);
    }
}
