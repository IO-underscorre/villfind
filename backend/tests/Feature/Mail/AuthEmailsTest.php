<?php

namespace Tests\Feature\Mail;

use App\Enums\Frontend;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use App\Notifications\VerifyEmailAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
