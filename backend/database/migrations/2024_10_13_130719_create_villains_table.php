<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The villains on the showcase. image and cv hold paths on the media disk
     * (they held URLs until 2026_12_13_100000); phone holds the international
     * prefix and the number, separated by a space.
     */
    public function up(): void
    {
        Schema::create('villains', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('image')->nullable();
            $table->string('cv')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Drops the villains.
     */
    public function down(): void
    {
        Schema::dropIfExists('villains');
    }
};
