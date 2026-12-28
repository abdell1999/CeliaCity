<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itinerary_translations', function (Blueprint $table): void {
            $table->foreignUuid('itinerary_id')->constrained('itineraries')->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('name', 180);
            $table->string('summary', 320);
            $table->timestamps();

            $table->primary(['itinerary_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itinerary_translations');
    }
};
