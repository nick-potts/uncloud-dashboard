<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('canvas_nodes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuidMorphs('canvasable');
            $table->integer('x');
            $table->integer('y');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('canvas_nodes');
    }
};
