<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ConfirmNewEmailAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_the_profile_shows_a_pending_email_change(): void
    {
        $user = User::factory()->create(['pending_email' => 'new-lair@example.com']);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('new-lair@example.com');
    }

    public function test_an_email_change_waits_for_the_link_sent_to_the_new_address(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'old-lair@example.com']);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'email' => 'new-lair@example.com',
                'current_password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile')
            ->assertSessionHas('status', 'email-change-requested');

        $user->refresh();
        $this->assertSame('old-lair@example.com', $user->email);
        $this->assertSame('new-lair@example.com', $user->pending_email);
        $this->assertNotNull($user->email_verified_at);
        Notification::assertSentOnDemand(
            ConfirmNewEmailAddress::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'new-lair@example.com',
        );
    }

    public function test_an_email_change_needs_the_current_password(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'email' => 'new-lair@example.com',
                'current_password' => 'wrong-password',
            ])
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/profile');

        $this->assertNull($user->fresh()->pending_email);
        Notification::assertNothingSent();
    }

    public function test_a_pending_email_change_can_be_cancelled(): void
    {
        $user = User::factory()->create(['pending_email' => 'new-lair@example.com']);

        $this
            ->actingAs($user)
            ->delete('/profile/pending-email')
            ->assertRedirect('/profile');

        $this->assertNull($user->fresh()->pending_email);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        // Users are soft deleted
        $this->assertSoftDeleted($user);
    }

    public function test_the_profile_page_shows_why_an_account_was_not_deleted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->followingRedirects()
            ->delete('/profile', ['password' => 'wrong-password'])
            ->assertOk()
            ->assertSee(trans('validation.current_password'));
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
