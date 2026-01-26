<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clusters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('api_url');
            $table->string('api_key');
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropColumn(['api_url', 'api_key']);
        });
    }

    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->string('api_url')->nullable();
            $table->string('api_key');
        });

        Schema::dropIfExists('clusters');
    }
};
