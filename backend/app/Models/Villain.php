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

class Villain extends Model
{
    use HasFactory, SoftDeletes;

    // user_id is set explicitly, never from request data
    protected $fillable = [
        'name',
        'slug',
        'image',
        'phone',
        'contact_email',
        'cv',
        'universe_id',
    ];

    // The public API shows contact_email, never the owner's account. The
    // image and the CV are paths on the media disk: the API shows their URLs
    protected $hidden = [
        'user_id',
        'deleted_at',
        'hidden_by_admin_at',
        'image',
        'cv',
    ];

    protected $casts = [
        'hidden_by_admin_at' => 'datetime',
    ];

    protected $appends = [
        'image_url',
        'cv_url',
    ];

    /**
     * The disk that holds the villains' images and CVs (config/filesystems.php).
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

    private function mediaUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        // An address outside the media disk, which the migration to paths
        // could not convert, is kept as it is
        return Str::startsWith($path, ['http://', 'https://']) ? $path : static::mediaDisk()->url($path);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function universe()
    {
        return $this->belongsTo(Universe::class);
    }

    public function skills()
    {
        return $this->belongsToMany(Skill::class, 'skill_villain');
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'service_villain');
    }

    public function ratings()
    {
        return $this->belongsToMany(Rating::class, ('rating_villain'))->withPivot('id', 'villain_id', 'rating_id', 'full_name', 'content', 'created_at')->withTimestamps();
    }

    /**
     * The same rows as ratings(), as Review models.
     */
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    /**
     * The conversations clients started with the villain.
     */
    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }

    public function views()
    {
        return $this->hasMany(View::class);
    }

    public function sponsorships()
    {
        return $this->belongsToMany(Sponsorship::class, ('sponsorship_villain'))->withPivot('purchase_price', 'transaction_id', 'expiration_date', 'created_at')->withTimestamps();
    }

    /**
     * When the villain's sponsorship ends, or null when it is not sponsored.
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
