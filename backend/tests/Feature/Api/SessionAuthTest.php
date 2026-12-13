<?php

namespace Tests\Feature\Api;

use App\Models\Universe;
use App\Models\User;
use App\Models\Villain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Requests come from the SPA, as Sanctum's stateful check expects
        $this->withHeader('Referer', config('app.frontend_url').'/');
    }

    private function villainOwnedBy(User $user): Villain
    {
        $villain = new Villain([
            'name' => 'Doctor Test',
            'slug' => 'doctor-test',
            'universe_id' => Universe::create(['name' => 'Test Universe'])->id,
        ]);
        $villain->user_id = $user->id;
        $villain->save();

        return $villain;
    }

    public function test_the_csrf_cookie_endpoint_sets_the_xsrf_token(): void
    {
        $this->get('/sanctum/csrf-cookie')
            ->assertNoContent()
            ->assertCookie('XSRF-TOKEN');
    }

    public function test_users_can_log_in(): void
    {
        $user = User::factory()->create();
        $villain = $this->villainOwnedBy($user);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.villain.slug', $villain->slug);

        $this->assertAuthenticatedAs($user);
    }

    public function test_users_cannot_log_in_with_a_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_login_validates_its_fields_as_json_even_without_the_accept_header(): void
    {
        $this->post('/api/login', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-password'])
                ->assertUnprocessable();
        }

        // Even the right password is refused until the lockout expires
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', fn (string $message) => str_contains($message, 'Too many login attempts'));

        $this->assertGuest();
    }

    public function test_the_rate_limit_is_shared_with_the_blade_login(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', fn (string $message) => str_contains($message, 'Too many login attempts'));
    }

    public function test_logged_in_users_cannot_log_in_again(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertConflict();
    }

    public function test_the_current_user_endpoint_returns_the_user_and_their_villain(): void
    {
        $user = User::factory()->create();
        $villain = $this->villainOwnedBy($user);

        $this->actingAs($user)
            ->getJson('/api/user')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at->toIso8601String(),
                    'pending_email' => null,
                    'villain' => [
                        'id' => $villain->id,
                        'name' => $villain->name,
                        'slug' => $villain->slug,
                        'image_url' => null,
                    ],
                ],
            ]);
    }

    public function test_the_current_user_endpoint_never_exposes_sensitive_fields(): void
    {
        $user = User::factory()->create(['remember_token' => 'secret-remember-token']);
        $this->villainOwnedBy($user);

        $response = $this->actingAs($user)->getJson('/api/user')->assertOk();

        $response->assertExactJsonStructure([
            'data' => ['id', 'email', 'email_verified_at', 'pending_email', 'villain' => ['id', 'name', 'slug', 'image_url']],
        ]);
        $response->assertJsonMissingPaths([
            'data.password',
            'data.remember_token',
            'data.deleted_at',
            'data.villain.user_id',
            'data.villain.deleted_at',
        ]);
        $response->assertDontSee($user->password, false);
        $response->assertDontSee('secret-remember-token');
    }

    public function test_the_current_user_endpoint_works_for_users_without_a_villain(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.villain', null);
    }

    public function test_guests_get_401_as_json_from_the_current_user_endpoint(): void
    {
        // No Accept header: the API answers in JSON anyway, never with a redirect
        $this->get('/api/user')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_users_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/logout')->assertNoContent();

        $this->assertGuest('web');
    }

    public function test_guests_cannot_log_out(): void
    {
        $this->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_the_session_api_refuses_clients_other_than_the_spa(): void
    {
        $user = User::factory()->create();

        // An origin that is not a stateful domain gets no session
        $this->withHeader('Referer', 'https://evil.example/')
            ->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden();

        $this->assertGuest();
    }

    public function test_the_public_api_stays_stateless(): void
    {
        $this->getJson('/api/universes')
            ->assertOk()
            ->assertCookieMissing(config('session.cookie'))
            ->assertCookieMissing('XSRF-TOKEN');
    }
}
