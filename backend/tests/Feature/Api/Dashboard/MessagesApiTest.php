<?php

namespace Tests\Feature\Api\Dashboard;

use App\Models\Message;
use App\Models\Villain;
use Illuminate\Support\Carbon;

class MessagesApiTest extends DashboardTestCase
{
    private function messageFor(Villain $villain, string $name = 'Jane Client', ?Carbon $sentAt = null): Message
    {
        $message = Message::create([
            'villain_id' => $villain->id,
            'full_name' => $name,
            'email' => 'client@example.com',
            'phone' => '+39 333 1234567',
            'content' => 'I need a nemesis for my birthday.',
        ]);

        if ($sentAt) {
            $message->forceFill(['created_at' => $sentAt])->save();
        }

        return $message;
    }

    public function test_users_see_their_villains_messages_newest_first(): void
    {
        [, $villain] = $this->signInWithVillain();
        $this->messageFor($villain, 'Older Client', now()->subDay());
        $this->messageFor($villain, 'Newer Client');
        $this->messageFor($this->createVillain(name: 'Other Villain'), 'Not Yours');

        $this->getJson('/api/dashboard/messages')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.full_name', 'Newer Client')
            ->assertJsonPath('data.1.full_name', 'Older Client')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonStructure(['data' => [['id', 'full_name', 'email', 'phone', 'content', 'sent_at']]]);
    }

    public function test_users_can_read_one_of_their_messages(): void
    {
        [, $villain] = $this->signInWithVillain();
        $message = $this->messageFor($villain);

        $this->getJson("/api/dashboard/messages/{$message->id}")
            ->assertOk()
            ->assertJsonPath('data.content', 'I need a nemesis for my birthday.')
            ->assertJsonMissingPath('data.villain_id');
    }

    public function test_users_can_delete_one_of_their_messages(): void
    {
        [, $villain] = $this->signInWithVillain();
        $message = $this->messageFor($villain);

        $this->deleteJson("/api/dashboard/messages/{$message->id}")->assertNoContent();

        $this->assertModelMissing($message);
    }

    public function test_another_villains_message_cannot_be_read_or_deleted(): void
    {
        [$user, , , $otherVillain] = $this->createMismatchedVillains();
        $message = $this->messageFor($otherVillain);
        $this->actingAs($user);

        $this->getJson("/api/dashboard/messages/{$message->id}")->assertNotFound();
        $this->deleteJson("/api/dashboard/messages/{$message->id}")->assertNotFound();

        $this->assertModelExists($message);
    }

    public function test_the_messages_are_paginated(): void
    {
        [, $villain] = $this->signInWithVillain();
        foreach (range(1, 25) as $i) {
            $this->messageFor($villain, "Client {$i}");
        }

        $this->getJson('/api/dashboard/messages?page=2')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_the_messages_are_guarded(): void
    {
        $this->assertVillainPagesAreGuarded([
            ['GET', '/api/dashboard/messages'],
            ['GET', '/api/dashboard/messages/1'],
            ['DELETE', '/api/dashboard/messages/1'],
        ]);
    }
}
