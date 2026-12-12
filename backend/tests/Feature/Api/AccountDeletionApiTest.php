<?php

namespace Tests\Feature\Api;

use App\Models\Universe;
use App\Models\User;
use App\Models\Villain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AccountDeletionApiTest extends TestCase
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

    public function test_users_can_delete_their_account(): void
    {
        $user = User::factory()->create();
        $villain = $this->villainOwnedBy($user);

        $this->actingAs($user)
            ->deleteJson('/api/user', ['password' => 'password'])
            ->assertNoContent();

        $this->assertGuest('web');
        $this->assertSoftDeleted($user);
        // The villain leaves the showcase with its account
        $this->assertSoftDeleted($villain);
        $this->getJson('/api/villain/doctor-test')->assertJsonPath('success', false);
    }

    public function test_a_deleted_account_cannot_log_in(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->deleteJson('/api/user', ['password' => 'password'])
            ->assertNoContent();

        $this->assertFalse(Auth::guard('web')->validate(['email' => $user->email, 'password' => 'password']));
    }

    public function test_the_password_must_be_right(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->deleteJson('/api/user', ['password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertNotSoftDeleted($user);
        $this->assertAuthenticatedAs($user);
    }

    public function test_guests_cannot_delete_an_account(): void
    {
        $user = User::factory()->create();

        $this->deleteJson('/api/user', ['password' => 'password'])->assertUnauthorized();

        $this->assertNotSoftDeleted($user);
    }

    public function test_guessing_the_password_is_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 6) as $attempt) {
            $this->actingAs($user)
                ->deleteJson('/api/user', ['password' => 'wrong-password'])
                ->assertUnprocessable();
        }

        $this->actingAs($user)
            ->deleteJson('/api/user', ['password' => 'password'])
            ->assertTooManyRequests();
        $this->assertNotSoftDeleted($user);
    }
}
