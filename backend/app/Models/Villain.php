<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Villain extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'image',
        'phone',
        'cv',
        'universe_id',
        'user_id',
    ];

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

    public function messages()
    {
        return $this->belongsToMany(Message::class);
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
     * Record a paid sponsorship. A new plan starts when the active one ends,
     * so buying again extends the sponsorship instead of overlapping it.
     *
     * Call it only after the payment succeeded: it does not check payments.
     */
    public function addSponsorship(Sponsorship $sponsorship, string $transactionId): void
    {
        DB::transaction(function () use ($sponsorship, $transactionId) {
            // Lock the villain row so two purchases cannot read the same expiration
            static::whereKey($this->id)->lockForUpdate()->first();

            $lastExpiration = $this->sponsorships()->max('sponsorship_villain.expiration_date');
            $start = $lastExpiration && Carbon::parse($lastExpiration)->isFuture()
                ? Carbon::parse($lastExpiration)
                : Carbon::now();

            $this->sponsorships()->attach($sponsorship->id, [
                'expiration_date' => $start->addHours($sponsorship->hours),
                'purchase_price' => $sponsorship->price,
                'transaction_id' => $transactionId,
            ]);
        });
    }
}
