<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('places', function (Blueprint $table): void {
            $table->string('opening_hours', 255)->nullable()->after('website');
            $table->string('admission_info', 160)->nullable()->after('opening_hours');
            $table->boolean('wheelchair_accessible')->default(false)->after('admission_info');
            $table->boolean('has_parking')->default(false)->after('wheelchair_accessible');
            $table->boolean('has_audio_guide')->default(false)->after('has_parking');
        });
    }

    public function down(): void
    {
        Schema::table('places', function (Blueprint $table): void {
            $table->dropColumn([
                'opening_hours',
                'admission_info',
                'wheelchair_accessible',
                'has_parking',
                'has_audio_guide',
            ]);
        });
    }
};
