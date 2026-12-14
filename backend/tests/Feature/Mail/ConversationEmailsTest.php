<?php

use App\Models\User;
use App\Notifications\NewConversationMessage;
use Illuminate\Support\Facades\Notification;

/*
 * The emails of conversations: each message tells the other side.
 */

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
    Notification::fake();
});

test('a client message emails the villain owner', function () {
    [$owner, $villain, $otherOwner] = $this->createMismatchedVillains();
    $client = User::factory()->create(['name' => 'Jane Client']);

    $this->actingAs($client)
        ->postJson("/api/villains/{$villain->id}/conversation", ['body' => 'Can you ruin my rival?'])
        ->assertCreated();

    Notification::assertSentTo($owner, NewConversationMessage::class, function (NewConversationMessage $notification) use ($owner) {
        $mail = $notification->toMail($owner);

        return $mail->subject === 'New message from Jane Client'
            && $mail->actionUrl === config('app.frontend_url')."/dashboard/conversations/{$notification->message->conversation_id}"
            && in_array('Can you ruin my rival?', $mail->introLines);
    });
    Notification::assertNotSentTo([$client, $otherOwner], NewConversationMessage::class);
});

test('the email names nobody when the sender left before it went out', function () {
    $client = User::factory()->create(['name' => 'Jane Client']);
    $owner = User::factory()->create();
    $conversation = conversationBetween($client, $this->createVillain($owner, 'Joker'));
    $message = $conversation->messages()->first();

    $client->delete();
    $mail = (new NewConversationMessage($message))->toMail($owner);

    expect($mail->subject)->toBe('New message on Villfind');
    expect($mail->greeting)->toBe('You have a new message');
});

test('a villain reply emails the client', function () {
    $client = User::factory()->create();
    $owner = User::factory()->create();
    $villain = $this->createVillain($owner, 'Joker');
    $conversation = conversationBetween($client, $villain);

    $this->actingAs($owner)
        ->postJson("/api/dashboard/conversations/{$conversation->id}/messages", ['body' => 'Deal.'])
        ->assertCreated();

    Notification::assertSentTo($client, NewConversationMessage::class, function (NewConversationMessage $notification) use ($client, $conversation) {
        $mail = $notification->toMail($client);

        return $mail->subject === 'New message from Joker'
            && $mail->actionUrl === config('app.frontend_url')."/account/conversations/{$conversation->id}";
    });
    Notification::assertNotSentTo($owner, NewConversationMessage::class);
});

test('a client reply emails the villain owner again', function () {
    $client = User::factory()->create();
    $owner = User::factory()->create();
    $conversation = conversationBetween($client, $this->createVillain($owner));

    $this->actingAs($client)
        ->postJson("/api/conversations/{$conversation->id}/messages", ['body' => 'When can you start?'])
        ->assertCreated();

    Notification::assertSentToTimes($owner, NewConversationMessage::class, 1);
});

test('a long message is shortened in the email', function () {
    $client = User::factory()->create();
    $owner = User::factory()->create();
    $conversation = conversationBetween($client, $this->createVillain($owner), str_repeat('a', 1000));

    $mail = (new NewConversationMessage($conversation->messages()->first()))->toMail($owner);

    expect(mb_strlen($mail->introLines[0]))->toBeLessThan(310);
    expect((string) $mail->render())->toContain('#35005f');
});
