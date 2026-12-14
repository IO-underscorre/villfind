<?php

use App\Models\Message;
use App\Models\Villain;
use Illuminate\Support\Carbon;

/*
 * The contact form messages in the dashboard: the list, reading and
 * deleting one, only for the villain they were sent to.
 */

/**
 * A contact form message to the villain, sent at the given time or now.
 */
function messageFor(Villain $villain, string $name = 'Jane Client', ?Carbon $sentAt = null): Message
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

test('users see their villains messages newest first', function () {
    [, $villain] = $this->signInWithVillain();
    messageFor($villain, 'Older Client', now()->subDay());
    messageFor($villain, 'Newer Client');
    messageFor($this->createVillain(name: 'Other Villain'), 'Not Yours');

    $this->getJson('/api/dashboard/messages')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.full_name', 'Newer Client')
        ->assertJsonPath('data.1.full_name', 'Older Client')
        ->assertJsonPath('meta.total', 2)
        ->assertJsonStructure(['data' => [['id', 'full_name', 'email', 'phone', 'content', 'sent_at']]]);
});

test('users can read one of their messages', function () {
    [, $villain] = $this->signInWithVillain();
    $message = messageFor($villain);

    $this->getJson("/api/dashboard/messages/{$message->id}")
        ->assertOk()
        ->assertJsonPath('data.content', 'I need a nemesis for my birthday.')
        ->assertJsonMissingPath('data.villain_id');
});

test('users can delete one of their messages', function () {
    [, $villain] = $this->signInWithVillain();
    $message = messageFor($villain);

    $this->deleteJson("/api/dashboard/messages/{$message->id}")->assertNoContent();

    $this->assertModelMissing($message);
});

test('another villains message cannot be read or deleted', function () {
    [$user, , , $otherVillain] = $this->createMismatchedVillains();
    $message = messageFor($otherVillain);
    $this->actingAs($user);

    $this->getJson("/api/dashboard/messages/{$message->id}")->assertNotFound();
    $this->deleteJson("/api/dashboard/messages/{$message->id}")->assertNotFound();

    $this->assertModelExists($message);
});

test('the messages are paginated', function () {
    [, $villain] = $this->signInWithVillain();
    foreach (range(1, 25) as $i) {
        messageFor($villain, "Client {$i}");
    }

    $this->getJson('/api/dashboard/messages?page=2')
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('meta.last_page', 2);
});

test('the messages are guarded', function () {
    $this->assertVillainPagesAreGuarded([
        ['GET', '/api/dashboard/messages'],
        ['GET', '/api/dashboard/messages/1'],
        ['DELETE', '/api/dashboard/messages/1'],
    ]);
});
