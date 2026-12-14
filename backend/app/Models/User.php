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
 * An account. Every account is a client, which writes to villains and reviews
 * them; one that owns a villain also runs it from the dashboard, and an
 * administrator (is_admin) also moderates the site from the admin area.
 *
 * Reviews, conversations, the dashboard and the admin area need a verified
 * email address (the "verified" middleware). The account keeps a language
 * (locale), which its emails are written in. Deleting it is soft: the row
 * stays, and its villain leaves the showcase with it.
 */
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * Filled from validated input. is_admin, locale and the verification and
     * pending email columns are set explicitly, never from a request.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The database default, repeated so that a model just created and not
     * read back already says it is not an administrator.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_admin' => false,
    ];

    /**
     * Never serialized. The API shows accounts through UserResource and the
     * admin AccountResource anyway; this guards anything that serializes the
     * model directly.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_admin' => 'boolean',
    ];

    /**
     * The villain the account runs, if any: at most one, and none while an
     * administrator keeps the account's villain hidden.
     */
    public function villain()
    {
        return $this->hasOne(Villain::class);
    }

    /**
     * Whether an administrator hid the account's villain. The owner then
     * cannot run it, nor create another one (EnsureUserHasVillain and the
     * dashboard's VillainController check it).
     */
    public function villainHiddenByAdmin(): bool
    {
        return $this->hasOne(Villain::class)->onlyTrashed()->whereNotNull('hidden_by_admin_at')->exists();
    }

    /**
     * The reviews the account wrote, one per villain at most (a unique index).
     */
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /**
     * The account's conversations as a client, one per villain (a unique
     * index). Those of its villain are Villain::conversations().
     */
    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * The language of the account's emails. Laravel switches to it while it
     * builds a notification or a mailable addressed to the account.
     */
    public function preferredLocale(): string
    {
        return $this->locale;
    }

    /**
     * Sends the verification link, which leads to the front end instead of
     * Laravel's own route.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailAddress);
    }

    /**
     * Sends the password reset link, which leads to the front end instead of
     * Laravel's own route.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordLink($token));
    }

    /**
     * Gives a new account the language of the request that created it.
     *
     * A deleted account hides its villain; restoring the account brings back
     * the villain hidden with it, not one deleted earlier on its own. A force
     * delete removes both, through the foreign key.
     */
    protected static function booted(): void
    {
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
