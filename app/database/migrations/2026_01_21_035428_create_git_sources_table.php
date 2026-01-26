<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('git_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('git_provider_id')->constrained()->cascadeOnDelete();
            $table->string('repo'); // owner/repo
            $table->string('branch');
            $table->string('context'); // path in repo
            $table->string('build_method'); // dockerfile, railpack
            $table->string('dockerfile')->nullable(); // only for dockerfile builds
            $table->boolean('wait_for_ci')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('git_sources');
    }
};
