<?php

namespace Tests\Feature\Api;

use App\Enums\Frontend;
use App\Models\Skill;
use App\Models\Universe;
use App\Models\User;
use App\Notifications\VerifyEmailAddress;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Referer', config('app.frontend_url').'/');
    }

    /**
     * @return array<string, mixed>
     */
    private function registrationForm(): array
    {
        return [
            'name' => 'Test Villain',
            'email' => 'test@example.com',
            'universe_id' => Universe::create(['name' => 'Test Universe'])->id,
            'skills' => [Skill::create(['name' => 'Teleportation'])->id],
            'password' => 'Villain#2026',
            'password_confirmation' => 'Villain#2026',
        ];
    }

    /**
     * The link of the verification email sent to the user.
     */
    private function linkSentTo(User $user): string
    {
        $link = null;
        Notification::assertSentTo($user, VerifyEmailAddress::class, function (VerifyEmailAddress $notification) use ($user, &$link) {
            $link = $notification->toMail($user)->actionUrl;

            return true;
        });

        return $link;
    }

    /**
     * The API request the SPA page makes for a link: same path and query.
     */
    private function apiPathFor(string $spaLink): string
    {
        $prefix = config('app.frontend_url').'/account/verify-email/';
        $this->assertStringStartsWith($prefix, $spaLink);

        return '/api/email/verify/'.substr($spaLink, strlen($prefix));
    }

    private function signedApiPath(User $user, ?string $hash = null, int $minutes = 60): string
    {
        return URL::temporarySignedRoute(
            'api.verification.verify',
            now()->addMinutes($minutes),
            ['id' => $user->id, 'hash' => $hash ?? sha1($user->email)],
            absolute: false,
        );
    }

    public function test_spa_registration_sends_a_link_to_the_spa(): void
    {
        Notification::fake();

        $this->postJson('/api/register', $this->registrationForm())->assertCreated();

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmailAddress::class, fn ($notification) => $notification->frontend === Frontend::Spa);
        $this->apiPathFor($this->linkSentTo($user));
    }

    public function test_blade_registration_sends_a_link_to_the_blade_route(): void
    {
        Notification::fake();

        $this->post('/process', $this->registrationForm());

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertStringStartsWith(url('/verify-email/'.$user->id), $this->linkSentTo($user));
    }

    public function test_the_link_of_the_email_verifies_the_address_without_login(): void
    {
        Notification::fake();
        $this->postJson('/api/register', $this->registrationForm())->assertCreated();
        $user = User::where('email', 'test@example.com')->firstOrFail();
        $path = $this->apiPathFor($this->linkSentTo($user));

        // The link is opened on another device: no session
        $this->app['auth']->guard('web')->logout();
        Event::fake([Verified::class]);

        $this->postJson($path)->assertOk()->assertJson(['status' => 'verified']);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);
    }

    public function test_a_used_link_reports_the_address_as_already_verified(): void
    {
        $user = User::factory()->create();

        $this->postJson($this->signedApiPath($user))->assertOk()->assertJson(['status' => 'already-verified']);
    }

    public function test_an_expired_link_is_refused(): void
    {
        $user = User::factory()->unverified()->create();
        $path = $this->signedApiPath($user, minutes: 60);

        $this->travel(61)->minutes();

        $this->postJson($path)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_a_tampered_link_is_refused(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();

        // Same signature, another user's id
        $path = str_replace("/{$user->id}/", "/{$other->id}/", $this->signedApiPath($user));

        $this->postJson($path)->assertForbidden();
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
    }

    public function test_a_link_for_another_address_is_refused(): void
    {
        $user = User::factory()->unverified()->create();

        // Validly signed, but for the address the user had before
        $this->postJson($this->signedApiPath($user, sha1('old@example.com')))->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_logged_in_users_can_ask_for_a_new_link(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->postJson('/api/email/verification-notification')
            ->assertAccepted()
            ->assertJson(['status' => 'verification-link-sent']);

        Notification::assertSentTo($user, VerifyEmailAddress::class, fn ($notification) => $notification->frontend === Frontend::Spa);
    }

    public function test_verified_users_get_no_new_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/email/verification-notification')
            ->assertOk()
            ->assertJson(['status' => 'already-verified']);

        Notification::assertNothingSent();
    }

    public function test_guests_cannot_ask_for_a_new_link(): void
    {
        $this->postJson('/api/email/verification-notification')->assertUnauthorized();
    }

    public function test_new_links_are_rate_limited(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        foreach (range(1, 6) as $attempt) {
            $this->actingAs($user)->postJson('/api/email/verification-notification')->assertAccepted();
        }

        $this->actingAs($user)->postJson('/api/email/verification-notification')->assertTooManyRequests();
    }

    public function test_unverified_users_cannot_open_the_admin_area(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/admin')->assertRedirect(route('verification.notice'));
    }

    public function test_asking_for_an_email_change_keeps_the_verified_address(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/user/email', ['email' => 'new@example.com', 'current_password' => 'password'])
            ->assertAccepted();

        // The new address is verified by its own link (see EmailChangeApiTest)
        $this->assertNotNull($user->fresh()->email_verified_at);
        Notification::assertNotSentTo($user, VerifyEmailAddress::class);
    }
}
