<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The name an account shows to others: on its reviews and in its
     * conversations. Accounts were villains only until now, so each existing
     * one takes its villain's name, or the start of its email address.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id');
        });

        DB::table('users')->update([
            'name' => DB::raw("COALESCE(
                (SELECT villains.name FROM villains WHERE villains.user_id = users.id ORDER BY villains.id LIMIT 1),
                SUBSTRING_INDEX(users.email, '@', 1)
            )"),
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->nullable(false)->change();
        });
    }

    /**
     * Drops the column.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }
};
