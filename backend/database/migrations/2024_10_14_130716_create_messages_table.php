<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The messages visitors send from a villain's contact form, with the
     * sender's name and contacts. They go with their villain.
     */
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('villain_id')->constrained('villains')->cascadeOnDelete();
            $table->string('full_name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->text('content');
            $table->timestamps();
        });
    }

    /**
     * Drops the messages.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
