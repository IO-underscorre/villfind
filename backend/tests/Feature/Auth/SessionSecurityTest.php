<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * What a session stores to remember the password it logged in with.
     */
    private function sessionHashOf(User $user): string
    {
        return Auth::guard('web')->hashPasswordForCookie($user->getAuthPassword());
    }

    /**
     * A session that logged in before the password changed on another device
     * (a reset or a change): it still holds the hash of the old password.
     */
    private function staleSession(User $user): array
    {
        $oldHash = $this->sessionHashOf($user);
        $user->forceFill(['password' => Hash::make('Changed#2026')])->save();

        return ['password_hash_web' => $oldHash];
    }

    public function test_a_blade_session_with_the_current_password_stays_open(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['password_hash_web' => $this->sessionHashOf($user)])
            ->get('/profile')
            ->assertOk();
    }

    public function test_a_blade_session_ends_when_the_password_changes_elsewhere(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession($this->staleSession($user))
            ->get('/profile')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_an_spa_session_with_the_current_password_stays_open(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withHeader('Referer', config('app.frontend_url').'/')
            ->withSession(['password_hash_web' => $this->sessionHashOf($user)])
            ->getJson('/api/user')
            ->assertOk();
    }

    public function test_an_spa_session_ends_when_the_password_changes_elsewhere(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withHeader('Referer', config('app.frontend_url').'/')
            ->withSession($this->staleSession($user))
            ->getJson('/api/user')
            ->assertUnauthorized();

        $this->assertGuest();
    }

    public function test_the_session_that_changes_the_password_stays_logged_in(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['password_hash_web' => $this->sessionHashOf($user)])
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'Changed#2026',
                'password_confirmation' => 'Changed#2026',
            ])
            ->assertSessionHasNoErrors();

        // The session now holds the new password, so its next requests pass
        $this->assertAuthenticatedAs($user);
        $this->assertSame($this->sessionHashOf($user->fresh()), session('password_hash_web'));
    }

    public function test_spa_login_lockouts_are_logged(): void
    {
        Log::spy();
        $user = User::factory()->create();

        foreach (range(1, 6) as $attempt) {
            $this->withHeader('Referer', config('app.frontend_url').'/')
                ->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message, array $context) => str_contains($message, 'locked out')
                && $context['email'] === $user->email
                && $context['ip'] === '127.0.0.1')
            ->once();
    }

    public function test_login_lockouts_are_logged(): void
    {
        Log::spy();
        $user = User::factory()->create();

        foreach (range(1, 6) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message, array $context) => str_contains($message, 'locked out')
                && $context['email'] === $user->email
                && $context['ip'] === '127.0.0.1')
            ->once();
    }
}
