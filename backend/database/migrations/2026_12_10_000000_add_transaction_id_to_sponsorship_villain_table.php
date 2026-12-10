<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keep the Braintree transaction id of every paid sponsorship, so each
     * order can be matched with its payment (refunds, disputes, audits).
     */
    public function up(): void
    {
        Schema::table('sponsorship_villain', function (Blueprint $table) {
            $table->string('transaction_id')->nullable()->unique()->after('purchase_price');
        });
    }

    public function down(): void
    {
        Schema::table('sponsorship_villain', function (Blueprint $table) {
            $table->dropUnique(['transaction_id']);
            $table->dropColumn('transaction_id');
        });
    }
};
