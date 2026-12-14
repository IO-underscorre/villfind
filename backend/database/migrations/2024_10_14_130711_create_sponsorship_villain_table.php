<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The purchases of sponsorships, one row per payment, with the price paid
     * and when it ends.
     *
     * onCascade() is not a method of Laravel's foreign keys, so it does
     * nothing: both keys have no ON DELETE rule, and a villain or plan with
     * orders cannot be deleted for good. Villains are only soft deleted.
     */
    public function up(): void
    {
        Schema::create('sponsorship_villain', function (Blueprint $table) {
            $table->id();
            $table->foreignId('villain_id')->nullable()->constrained('villains')->onCascade('set null');
            $table->foreignId('sponsorship_id')->nullable()->constrained('sponsorships')->onCascade('set null');
            $table->decimal('purchase_price');
            $table->dateTime('expiration_date');
            $table->timestamps();
        });
    }

    /**
     * Drops the purchases.
     */
    public function down(): void
    {
        Schema::dropIfExists('sponsorship_villain');
    }
};
