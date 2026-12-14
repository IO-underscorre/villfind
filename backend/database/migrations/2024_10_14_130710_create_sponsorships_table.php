<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The sponsorship plans on sale: price in the currency of
     * STRIPE_CURRENCY, with two decimals, and how many hours a purchase lasts.
     */
    public function up(): void
    {
        Schema::create('sponsorships', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('price');
            $table->smallInteger('hours')->unsigned();
            $table->text('description');
            $table->timestamps();
        });
    }

    /**
     * Drops the plans.
     */
    public function down(): void
    {
        Schema::dropIfExists('sponsorships');
    }
};
