<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A villain on the showcase, run by one account (user_id) from the dashboard.
 *
 * Its slug, made from the name, is its public address. The image and the CV
 * are paths on the media disk; the API shows them as image_url and cv_url.
 * Deleting it is soft: it leaves the showcase, while its reviews, messages
 * and orders stay in the database. hidden_by_admin_at marks a villain an
 * administrator hid, which its owner cannot bring back.
 */
class Villain extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Filled from validated input. user_id and hidden_by_admin_at are set
     * explicitly, never from a request.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'slug',
        'image',
        'phone',
        'contact_email',
        'cv',
        'universe_id',
    ];

    /**
     * The public API shows contact_email, never the owner's account, and the
     * URLs of the image and the CV instead of their paths on the disk.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'user_id',
        'deleted_at',
        'hidden_by_admin_at',
        'image',
        'cv',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'hidden_by_admin_at' => 'datetime',
    ];

    /**
     * @var array<int, string>
     */
    protected $appends = [
        'image_url',
        'cv_url',
    ];

    /**
     * The disk that holds the villains' images and CVs: MEDIA_DISK, read as
     * filesystems.media in config/filesystems.php.
     */
    public static function mediaDisk(): Filesystem
    {
        return Storage::disk(config('filesystems.media'));
    }

    /**
     * The public URL of the image, or null when the villain has none.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->mediaUrl($this->image));
    }

    /**
     * The public URL of the CV, or null when the villain has none.
     */
    protected function cvUrl(): Attribute
    {
        return Attribute::get(fn () => $this->mediaUrl($this->cv));
    }

    /**
     * The public URL of a file on the media disk. An absolute address is
     * returned as it is: one outside the media disk, which the migration to
     * paths could not convert, still works.
     */
    private function mediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://']) ? $path : static::mediaDisk()->url($path);
    }

    /**
     * The account that runs the villain.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The fictional universe the villain comes from, one of a fixed list.
     */
    public function universe()
    {
        return $this->belongsTo(Universe::class);
    }

    /**
     * What the villain can do, chosen from a fixed list: at least one.
     */
    public function skills()
    {
        return $this->belongsToMany(Skill::class, 'skill_villain');
    }

    /**
     * What the villain offers to clients, chosen from a fixed list.
     */
    public function services()
    {
        return $this->belongsToMany(Service::class, 'service_villain');
    }

    /**
     * The reviews as star ratings, through the rating_villain table, with
     * the review's fields on the pivot. The search counts and averages them;
     * reviews() reaches the same rows as models.
     */
    public function ratings()
    {
        return $this->belongsToMany(Rating::class, ('rating_villain'))->withPivot('id', 'villain_id', 'rating_id', 'full_name', 'content', 'created_at')->withTimestamps();
    }

    /**
     * The same rows as ratings(), as Review models, with an author and an id
     * of their own.
     */
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /**
     * The one-off messages visitors sent through the contact form.
     */
    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    /**
     * The conversations clients with an account started with the villain.
     */
    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * The visits to the villain's public page, one per visitor and day.
     */
    public function views()
    {
        return $this->hasMany(View::class);
    }

    /**
     * The sponsorships bought, one row per payment, with what was paid, the
     * Stripe transaction and when that purchase ends.
     */
    public function sponsorships()
    {
        return $this->belongsToMany(Sponsorship::class, ('sponsorship_villain'))->withPivot('purchase_price', 'transaction_id', 'expiration_date', 'created_at')->withTimestamps();
    }

    /**
     * When the villain's sponsorship ends: the last end among its purchases,
     * or null when that is past and the villain is not sponsored.
     */
    public function sponsoredUntil(): ?Carbon
    {
        $lastExpiration = $this->sponsorships()->max('sponsorship_villain.expiration_date');

        return $lastExpiration && Carbon::parse($lastExpiration)->isFuture()
            ? Carbon::parse($lastExpiration)
            : null;
    }

    /**
     * Record a paid sponsorship, once per payment: recording the same
     * transaction again does nothing. A new plan starts when the active one
     * ends, so buying again extends the sponsorship instead of overlapping it.
     *
     * Call it only after the payment succeeded: it does not check payments.
     *
     * @param  string  $pricePaid  the amount charged, which may differ from the plan's current price
     * @return bool whether this call recorded it
     */
    public function addSponsorship(Sponsorship $sponsorship, string $transactionId, string $pricePaid): bool
    {
        return DB::transaction(function () use ($sponsorship, $transactionId, $pricePaid) {
            // Lock the villain row so that two calls cannot read the same
            // expiration, nor both find the transaction missing
            static::withTrashed()->whereKey($this->id)->lockForUpdate()->first();

            if (DB::table('sponsorship_villain')->where('transaction_id', $transactionId)->exists()) {
                return false;
            }

            $start = $this->sponsoredUntil() ?? Carbon::now();

            $this->sponsorships()->attach($sponsorship->id, [
                'expiration_date' => $start->addHours($sponsorship->hours),
                'purchase_price' => $pricePaid,
                'transaction_id' => $transactionId,
            ]);

            return true;
        });
    }
}
