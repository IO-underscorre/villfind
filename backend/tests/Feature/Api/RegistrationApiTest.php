<?php

namespace Tests\Feature\Api;

use App\Models\Skill;
use App\Models\Universe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationApiTest extends TestCase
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
    private function form(array $overrides = []): array
    {
        $universe = Universe::firstOrCreate(['name' => 'Test Universe']);
        $skills = collect(['Teleportation', 'Mind Control'])->map(fn ($name) => Skill::firstOrCreate(['name' => $name]));

        return array_merge([
            'name' => 'Test Villain',
            'email' => 'test@example.com',
            'universe_id' => $universe->id,
            'skills' => $skills->pluck('id')->all(),
            'password' => 'Villain#2026',
            'password_confirmation' => 'Villain#2026',
        ], $overrides);
    }

    public function test_new_users_can_register_with_their_villain(): void
    {
        $form = $this->form();

        $this->postJson('/api/register', $form)
            ->assertCreated()
            ->assertJsonPath('data.email', 'test@example.com')
            ->assertJsonPath('data.villain.name', 'Test Villain')
            ->assertJsonPath('data.villain.slug', 'test-villain')
            ->assertJsonMissingPath('data.password');

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertEqualsCanonicalizing($form['skills'], $user->villain->skills->pluck('id')->all());
    }

    public function test_registration_validates_every_field(): void
    {
        $this->postJson('/api/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'universe_id', 'skills', 'password']);

        $this->assertGuest();
    }

    public function test_registration_requires_a_strong_confirmed_password(): void
    {
        $this->postJson('/api/register', $this->form(['password' => 'password', 'password_confirmation' => 'password']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->postJson('/api/register', $this->form(['password_confirmation' => 'Different#2026']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_email_can_be_registered_only_once(): void
    {
        User::factory()->create(['email' => 'test@example.com']);

        $this->postJson('/api/register', $this->form())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_unknown_universes_and_skills_are_refused(): void
    {
        $this->postJson('/api/register', $this->form(['universe_id' => 999, 'skills' => [999]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['universe_id', 'skills.0']);

        $this->assertDatabaseCount('villains', 0);
    }

    public function test_fields_outside_the_form_are_ignored(): void
    {
        $this->postJson('/api/register', $this->form(['email_verified_at' => '2020-01-01', 'user_id' => 999]))
            ->assertCreated();

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame($user->id, $user->villain->user_id);
    }

    public function test_logged_in_users_cannot_register(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/register', $this->form())
            ->assertConflict();
    }

    public function test_registration_is_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/register', [])->assertUnprocessable();
        }

        $this->postJson('/api/register', $this->form())->assertTooManyRequests();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_the_blade_registration_form_is_rate_limited_too(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post('/process', []);
        }

        $this->post('/process', $this->form())->assertTooManyRequests();

        $this->assertGuest();
    }
}
