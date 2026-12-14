<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The reviews: the villain, the stars (rating_id), the author's name and
     * the text. They go with their villain.
     */
    public function up(): void
    {
        Schema::create('rating_villain', function (Blueprint $table) {
            $table->id();
            $table->foreignId('villain_id')->constrained('villains')->cascadeOnDelete();
            $table->foreignId('rating_id')->constrained('ratings')->cascadeOnDelete();
            $table->string('full_name');
            $table->text('content')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Drops the reviews.
     */
    public function down(): void
    {
        Schema::dropIfExists('rating_villain');
    }
};
