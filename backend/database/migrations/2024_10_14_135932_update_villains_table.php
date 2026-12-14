<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each villain's owner and universe; the villain goes with either.
     */
    public function up(): void
    {
        Schema::table('villains', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->after('id');
            $table->foreignId('universe_id')->constrained('universes')->cascadeOnDelete()->after('user_id');
        });
    }

    /**
     * Drops the owner and universe keys and columns.
     */
    public function down(): void
    {
        Schema::table('villains', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
            $table->dropForeign(['universe_id']);
            $table->dropColumn('universe_id');
        });
    }
};
