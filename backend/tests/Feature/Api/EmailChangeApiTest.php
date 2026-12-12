<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Notifications\ConfirmNewEmailAddress;
use App\Notifications\EmailAddressChanged;
use App\Notifications\EmailAlreadyRegistered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailChangeApiTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_EMAIL = 'new-lair@example.com';

    protected function setUp(): void
    {
        parent::setUp();

        // Requests come from the SPA, as Sanctum's stateful check expects
        $this->withHeader('Referer', config('app.frontend_url').'/');
        Notification::fake();
    }

    private function requestChange(User $user, string $email = self::NEW_EMAIL, string $password = 'password')
    {
        return $this->actingAs($user)->putJson('/api/user/email', [
            'email' => $email,
            'current_password' => $password,
        ]);
    }

    /**
     * The API path of the link the user received, as the SPA page posts it.
     */
    private function linkSentTo(string $email): string
    {
        $link = null;

        Notification::assertSentOnDemand(
            ConfirmNewEmailAddress::class,
            function (ConfirmNewEmailAddress $notification, array $channels, AnonymousNotifiable $notifiable) use ($email, &$link) {
                if ($notifiable->routes['mail'] !== $email) {
                    return false;
                }
                $link = $notification->toMail($notifiable)->actionUrl;

                return true;
            },
        );

        $prefix = config('app.frontend_url').'/account/confirm-email/';
        $this->assertStringStartsWith($prefix, $link);

        return '/api/email/change/'.substr($link, strlen($prefix));
    }

    public function test_a_change_waits_for_the_link_sent_to_the_new_address(): void
    {
        $user = User::factory()->create(['email' => 'old-lair@example.com']);

        $this->requestChange($user)
            ->assertAccepted()
            ->assertJsonPath('data.email', 'old-lair@example.com')
            ->assertJsonPath('data.pending_email', self::NEW_EMAIL);

        $this->linkSentTo(self::NEW_EMAIL);
        $this->assertSame('old-lair@example.com', $user->fresh()->email);
    }

    public function test_the_link_moves_the_account_and_tells_the_old_address(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'old-lair@example.com']);
        $this->requestChange($user)->assertAccepted();

        // No login needed: the link can be opened on another device
        $this->app['auth']->forgetGuards();
        $this->postJson($this->linkSentTo(self::NEW_EMAIL))
            ->assertOk()
            ->assertJsonPath('status', 'email-changed');

        $user->refresh();
        $this->assertSame(self::NEW_EMAIL, $user->email);
        $this->assertNull($user->pending_email);
        // Opening the link proved access to the new inbox
        $this->assertNotNull($user->email_verified_at);
        Notification::assertSentOnDemand(
            EmailAddressChanged::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'old-lair@example.com'
                && $notification->newEmail === self::NEW_EMAIL,
        );
    }

    public function test_a_link_works_only_once(): void
    {
        $user = User::factory()->create();
        $this->requestChange($user)->assertAccepted();
        $link = $this->linkSentTo(self::NEW_EMAIL);

        $this->postJson($link)->assertOk();
        $this->postJson($link)->assertForbidden();
    }

    public function test_a_newer_request_makes_the_older_link_invalid(): void
    {
        $user = User::factory()->create();
        $this->requestChange($user)->assertAccepted();
        $olderLink = $this->linkSentTo(self::NEW_EMAIL);

        $this->requestChange($user, 'other-lair@example.com')->assertAccepted();

        $this->postJson($olderLink)->assertForbidden();
        $this->postJson($this->linkSentTo('other-lair@example.com'))->assertOk();
        $this->assertSame('other-lair@example.com', $user->fresh()->email);
    }

    public function test_a_cancelled_change_makes_the_link_invalid(): void
    {
        $user = User::factory()->create();
        $this->requestChange($user)->assertAccepted();
        $link = $this->linkSentTo(self::NEW_EMAIL);

        $this->deleteJson('/api/user/pending-email')
            ->assertOk()
            ->assertJsonPath('data.pending_email', null);

        $this->postJson($link)->assertForbidden();
        $this->assertNotSame(self::NEW_EMAIL, $user->fresh()->email);
    }

    public function test_a_tampered_or_expired_link_is_refused(): void
    {
        $user = User::factory()->create();
        $this->requestChange($user)->assertAccepted();
        $link = $this->linkSentTo(self::NEW_EMAIL);

        $this->postJson(str_replace(sha1(self::NEW_EMAIL), sha1('evil@example.com'), $link))->assertForbidden();

        $this->travel(61)->minutes();
        $this->postJson($link)->assertForbidden();

        $this->assertNotSame(self::NEW_EMAIL, $user->fresh()->email);
    }

    public function test_a_signed_link_for_another_address_is_refused(): void
    {
        $user = User::factory()->create();
        $this->requestChange($user)->assertAccepted();

        // Even a valid signature needs the hash of the pending address
        $path = URL::temporarySignedRoute(
            'api.email.change.confirm',
            now()->addHour(),
            ['id' => $user->id, 'hash' => sha1('evil@example.com')],
            absolute: false,
        );

        $this->postJson($path)->assertForbidden();
    }

    public function test_an_address_with_an_account_gets_a_notice_and_the_same_answer(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create();

        // The answer does not tell that the address is registered
        $this->requestChange($user, 'taken@example.com')
            ->assertAccepted()
            ->assertJsonPath('data.pending_email', 'taken@example.com');

        Notification::assertSentOnDemand(
            EmailAlreadyRegistered::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'taken@example.com',
        );
        // The notice, and no confirmation link
        Notification::assertCount(1);
    }

    public function test_an_address_taken_after_the_request_is_refused_at_confirmation(): void
    {
        $user = User::factory()->create(['email' => 'old-lair@example.com']);
        $this->requestChange($user)->assertAccepted();
        $link = $this->linkSentTo(self::NEW_EMAIL);

        User::factory()->create(['email' => self::NEW_EMAIL]);

        $this->postJson($link)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $user->refresh();
        $this->assertSame('old-lair@example.com', $user->email);
        $this->assertNull($user->pending_email);
    }

    public function test_the_current_password_must_be_right(): void
    {
        $user = User::factory()->create();

        $this->requestChange($user, password: 'wrong-password')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->assertNull($user->fresh()->pending_email);
        Notification::assertNothingSent();
    }

    public function test_the_new_address_must_be_valid_and_different(): void
    {
        $user = User::factory()->create(['email' => 'old-lair@example.com']);

        $this->requestChange($user, 'not-an-email')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->requestChange($user, 'old-lair@example.com')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'This is already your email address.']);

        Notification::assertNothingSent();
    }

    public function test_guests_cannot_change_an_email(): void
    {
        $this->putJson('/api/user/email', ['email' => self::NEW_EMAIL, 'current_password' => 'password'])
            ->assertUnauthorized();
        $this->deleteJson('/api/user/pending-email')->assertUnauthorized();
    }

    public function test_requests_are_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 6) as $attempt) {
            $this->requestChange($user, password: 'wrong-password')->assertUnprocessable();
        }

        $this->requestChange($user)->assertTooManyRequests();
        $this->assertNull($user->fresh()->pending_email);
    }
}
