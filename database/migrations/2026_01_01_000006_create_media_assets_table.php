<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('place_id')->nullable()->constrained('places')->nullOnDelete();
            $table->string('disk', 32);
            $table->string('path', 512);
            $table->string('thumbnail_path', 512)->nullable();
            $table->string('original_name', 255);
            $table->string('mime_type', 64);
            $table->bigInteger('size_bytes');
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->string('alt_text', 255)->default('');
            $table->string('kind', 16);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'place_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_assets');
    }
};
