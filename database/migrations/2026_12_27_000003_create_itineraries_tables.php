<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itineraries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('slug', 160);
            $table->string('name', 180);
            $table->string('summary', 320);
            $table->string('difficulty', 24)->default('easy');
            $table->integer('duration_minutes')->default(60);
            $table->decimal('distance_km', 6, 2)->default(1.00);
            $table->boolean('is_published')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'slug']);
            $table->index(['tenant_id', 'is_published', 'sort_order']);
        });

        Schema::create('itinerary_place', function (Blueprint $table): void {
            $table->foreignUuid('itinerary_id')->constrained('itineraries')->cascadeOnDelete();
            $table->foreignUuid('place_id')->constrained('places')->cascadeOnDelete();
            $table->integer('position')->default(0);

            $table->primary(['itinerary_id', 'place_id']);
            $table->index(['itinerary_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itinerary_place');
        Schema::dropIfExists('itineraries');
    }
};
