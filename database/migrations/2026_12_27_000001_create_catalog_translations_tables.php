<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_translations', function (Blueprint $table): void {
            $table->foreignUuid('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('name', 120);
            $table->timestamps();

            $table->primary(['category_id', 'locale']);
        });

        Schema::create('place_translations', function (Blueprint $table): void {
            $table->foreignUuid('place_id')->constrained('places')->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('name', 180);
            $table->string('summary', 320);
            $table->text('description_html');
            $table->timestamps();

            $table->primary(['place_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('place_translations');
        Schema::dropIfExists('category_translations');
    }
};
