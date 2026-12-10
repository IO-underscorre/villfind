<?php

namespace Tests\Feature\Auth;

use App\Models\Skill;
use App\Models\Universe;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register_with_their_villain(): void
    {
        $universe = Universe::create(['name' => 'Test Universe']);
        $skills = collect(['Teleportation', 'Mind Control'])->map(fn ($name) => Skill::create(['name' => $name]));

        // The registration form creates the user and their villain in one step
        $response = $this->from(route('register'))->post(route('process'), [
            'name' => 'Test Villain',
            'email' => 'test@example.com',
            'universe_id' => $universe->id,
            'skills' => $skills->pluck('id')->all(),
            'password' => 'Villain#2026',
            'password_confirmation' => 'Villain#2026',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(RouteServiceProvider::HOME);

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame('Test Villain', $user->villain->name);
        $this->assertSame('test-villain', $user->villain->slug);
        $this->assertEqualsCanonicalizing($skills->pluck('id')->all(), $user->villain->skills->pluck('id')->all());
    }

    public function test_registration_requires_a_strong_password(): void
    {
        $universe = Universe::create(['name' => 'Test Universe']);
        $skill = Skill::create(['name' => 'Teleportation']);

        $response = $this->from(route('register'))->post(route('process'), [
            'name' => 'Test Villain',
            'email' => 'test@example.com',
            'universe_id' => $universe->id,
            'skills' => [$skill->id],
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('password');
    }
}
