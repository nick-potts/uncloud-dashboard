<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->nullableUuidMorphs('image_source');
            $table->unsignedInteger('replicas')->default(1);
            $table->json('labels')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropMorphs('image_source');
            $table->dropColumn('replicas');
            $table->dropColumn('labels');
        });
    }
};
