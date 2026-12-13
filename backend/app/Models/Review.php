<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A client's review of a villain: a star rating (1 to 5, a row of ratings)
 * with the client's name and an optional comment.
 *
 * It lives in the rating_villain table, which the older code reaches as the
 * pivot of Villain::ratings(); as a model of its own a review has an id the
 * dashboard can link to.
 */
class Review extends Model
{
    protected $table = 'rating_villain';

    protected $fillable = [
        'villain_id',
        'rating_id',
        'full_name',
        'content',
    ];

    public function villain(): BelongsTo
    {
        return $this->belongsTo(Villain::class);
    }

    public function rating(): BelongsTo
    {
        return $this->belongsTo(Rating::class);
    }
}
