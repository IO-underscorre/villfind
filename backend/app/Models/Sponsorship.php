<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A sponsorship plan: a price, in the currency of STRIPE_CURRENCY, for some
 * hours at the top of the showcase. Each purchase is a row of sponsorship_villain, which keeps the
 * price paid, so changing a plan does not change past orders.
 */
class Sponsorship extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'price',
        'hours',
        'description',
    ];

    /**
     * The currency of every price and payment, as an upper-case ISO 4217 code
     * ("EUR") for the API. Orders keep no currency of their own: it is chosen
     * once, before the first sale.
     */
    public static function currency(): string
    {
        return strtoupper((string) config('services.stripe.currency'));
    }

    /**
     * The villains that bought the plan, one row per purchase.
     */
    public function villains()
    {
        return $this->belongsToMany(Villain::class, 'sponsorship_villain')
            ->withPivot('purchase_price', 'expiration_date')
            ->withTimestamps();
    }
}
