<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The views of the villains' pages: PageController::villainBySlug() writes
     * one per visitor IP, villain and day. after() and cascadeOnDelete() do
     * nothing on these columns: views go with their villain through the key.
     */
    public function up(): void
    {
        Schema::create('views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('villain_id')->constrained('villains')->cascadeOnDelete()->after('id');
            $table->string('visitor_ip')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Drops the views.
     */
    public function down(): void
    {

        Schema::dropIfExists('views');
    }
};
