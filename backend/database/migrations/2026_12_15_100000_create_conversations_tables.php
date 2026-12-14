<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A conversation between a client account and a villain, one per pair,
     * and its messages. Villains and accounts are soft deleted, so their
     * conversations stay; removing either for good removes (villain) or
     * anonymises (account) the conversation.
     */
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('villain_id')->constrained('villains')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // For sorting the lists by their latest message
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['villain_id', 'user_id']);
        });

        Schema::create('conversation_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            // Who wrote it: the villain's owner, or the client
            $table->boolean('from_villain');
            $table->text('body');
            // When the other side opened it; null while unread
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Drops both tables, messages first.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversation_messages');
        Schema::dropIfExists('conversations');
    }
};
