<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('machine_id');
            $table->foreignUuid('cluster_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('public_ip')->nullable();
            $table->string('management_ip')->nullable();
            $table->string('subnet')->nullable();
            $table->string('status');
            $table->foreignUuid('ssh_key_id')->nullable()->constrained('ssh_keys')->nullOnDelete();
            $table->string('ssh_user')->default('root');
            $table->timestamps();

            $table->unique(['cluster_id', 'machine_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servers');
    }
};
