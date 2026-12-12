<?php

namespace Tests\Feature\Auth;

use App\Enums\Frontend;
use App\Models\User;
use App\Notifications\PasswordChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'New-Villain#2026',
                'password_confirmation' => 'New-Villain#2026',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('New-Villain#2026', $user->refresh()->password));
        Notification::assertSentTo(
            $user,
            PasswordChanged::class,
            fn (PasswordChanged $notification) => $notification->frontend === Frontend::Blade,
        );
    }

    public function test_the_profile_page_shows_why_a_password_was_not_changed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->followingRedirects()
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'New-Villain#2026',
                'password_confirmation' => 'New-Villain#2026',
            ])
            ->assertOk()
            ->assertSee(trans('validation.current_password'));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'New-Villain#2026',
                'password_confirmation' => 'New-Villain#2026',
            ]);

        $response
            ->assertSessionHasErrorsIn('updatePassword', 'current_password')
            ->assertRedirect('/profile');
    }
}
