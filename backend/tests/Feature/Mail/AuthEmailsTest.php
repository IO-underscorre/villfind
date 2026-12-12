<?php

namespace Tests\Feature\Mail;

use App\Enums\Frontend;
use App\Models\User;
use App\Notifications\PasswordChanged;
use App\Notifications\ResetPasswordLink;
use App\Notifications\VerifyEmailAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AuthEmailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_verification_email_has_the_villfind_look(): void
    {
        $user = User::factory()->unverified()->create();
        $mail = (new VerifyEmailAddress(Frontend::Spa))->toMail($user);
        $html = (string) $mail->render();

        $this->assertSame('Confirm your email address', $mail->subject);
        $this->assertStringContainsString(asset('images/mail/logo.png'), $html);
        $this->assertStringContainsString('#35005f', $html);
        $this->assertStringContainsString(e($mail->actionUrl), $html);
        $this->assertStringNotContainsString('laravel.com', $html);
    }

    public function test_account_emails_are_queued(): void
    {
        Queue::fake();
        $user = User::factory()->unverified()->create();

        $user->sendEmailVerificationNotification();
        $user->sendPasswordResetNotification('a-token');

        Queue::assertPushed(SendQueuedNotifications::class, fn ($job) => $job->notification instanceof VerifyEmailAddress);
        Queue::assertPushed(SendQueuedNotifications::class, fn ($job) => $job->notification instanceof ResetPasswordLink);
    }

    public function test_queued_emails_do_not_expose_the_address_or_the_token(): void
    {
        config(['queue.default' => 'database']);
        $user = User::factory()->create(['email' => 'doom@example.com']);

        $user->sendPasswordResetNotification('secret-reset-token');

        $payload = DB::table('jobs')->value('payload');
        $this->assertNotNull($payload);
        $this->assertStringNotContainsString('secret-reset-token', $payload);
        $this->assertStringNotContainsString('doom@example.com', $payload);
    }

    public function test_the_reset_email_has_the_villfind_look(): void
    {
        $user = User::factory()->create();
        $mail = (new ResetPasswordLink('a-token', Frontend::Spa))->toMail($user);
        $html = (string) $mail->render();

        $this->assertSame('Reset your password', $mail->subject);
        $this->assertStringContainsString('Choose a new password', $html);
        $this->assertStringContainsString(e($mail->actionUrl), $html);
        $this->assertStringContainsString(config('app.frontend_url'), $html);
    }

    public function test_the_password_change_notice_leads_to_a_reset(): void
    {
        $user = User::factory()->create();

        $spaMail = (new PasswordChanged(Frontend::Spa))->toMail($user);
        $bladeMail = (new PasswordChanged(Frontend::Blade))->toMail($user);

        $this->assertSame('Your password was changed', $spaMail->subject);
        $this->assertSame(config('app.frontend_url').'/account/forgot-password', $spaMail->actionUrl);
        $this->assertSame(route('password.request'), $bladeMail->actionUrl);
        $this->assertStringContainsString('#35005f', (string) $spaMail->render());
    }
}
