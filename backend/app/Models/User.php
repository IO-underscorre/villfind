<?php

namespace App\Models;

use App\Notifications\ResetPasswordLink;
use App\Notifications\VerifyEmailAddress;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\App;
use Laravel\Sanctum\HasApiTokens;

/**
 * An account. Every account is a client, which contacts and reviews villains;
 * one that owns a villain also runs it from the dashboard, and an
 * administrator (is_admin, never mass assigned) also moderates the site. It
 * must verify its email address before using the dashboard or the admin area
 * (the "verified" middleware).
 */
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The column's default, also on a model just created.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_admin' => false,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_admin' => 'boolean',
    ];

    public function villain()
    {
        return $this->hasOne(Villain::class);
    }

    /**
     * Whether an administrator hid the account's villain: the owner then
     * cannot run it, nor create another one.
     */
    public function villainHiddenByAdmin(): bool
    {
        return $this->hasOne(Villain::class)->onlyTrashed()->whereNotNull('hidden_by_admin_at')->exists();
    }

    /**
     * The reviews the account wrote, one per villain at most.
     */
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /**
     * The account's conversations as a client, one per villain.
     */
    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * The language of the account's emails: Laravel writes notifications and
     * mailables sent to the account in it.
     */
    public function preferredLocale(): string
    {
        return $this->locale;
    }

    /**
     * Send the verification link, leading to the front end.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailAddress);
    }

    /**
     * Send the password reset link, leading to the front end.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordLink($token));
    }

    /**
     * A deleted account hides its villain; restoring the account brings back
     * the villain hidden with it. A force delete removes both (foreign key).
     */
    protected static function booted(): void
    {
        // A new account speaks the language its registration was made in
        static::creating(function (User $user) {
            $user->locale ??= App::getLocale();
        });

        static::deleted(function (User $user) {
            if (! $user->isForceDeleting()) {
                $user->villain?->delete();
            }
        });

        static::restoring(function (User $user) {
            Villain::onlyTrashed()
                ->where('user_id', $user->id)
                ->where('deleted_at', '>=', $user->deleted_at)
                ->restore();
        });
    }
}
