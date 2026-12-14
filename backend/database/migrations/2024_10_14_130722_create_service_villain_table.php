<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which services each villain offers. A row goes with its villain or
     * service.
     */
    public function up(): void
    {
        Schema::create('service_villain', function (Blueprint $table) {
            $table->foreignId('villain_id')->constrained('villains')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
        });
    }

    /**
     * Drops the pairs.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_villain');
    }
};
