<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('env_vars', function (Blueprint $table) {
            $table->id();
            $table->uuidMorphs('env_varable');
            $table->string('key');
            $table->text('value');
            $table->boolean('sealed')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('env_vars');
    }
};
