<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The star values a review can give, 1 to 5 (see RatingsTableSeeder).
     */
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->tinyInteger('value')->unsigned();
            $table->timestamps();
        });
    }

    /**
     * Drops the star values.
     */
    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};
