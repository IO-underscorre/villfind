<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The token of the latest password reset link of each address, hashed;
     * Laravel's password broker writes and checks it.
     */
    public function up(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Drops the reset tokens.
     */
    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
    }
};
