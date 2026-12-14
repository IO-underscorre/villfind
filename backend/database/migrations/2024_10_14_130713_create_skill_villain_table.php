<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which skills each villain has. A row goes with its villain or skill.
     */
    public function up(): void
    {
        Schema::create('skill_villain', function (Blueprint $table) {
            $table->foreignId('villain_id')->constrained('villains')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
        });
    }

    /**
     * Drops the pairs.
     */
    public function down(): void
    {
        Schema::dropIfExists('skill_villain');
    }
};
