<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_workspace', function (Blueprint $table) {
            $table->foreignId('user_id');
            $table->foreignId('workspace_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_workspace');
    }
};
