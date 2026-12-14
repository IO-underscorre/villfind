<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A client's review of a villain: a star rating (1 to 5, a row of ratings)
 * with an optional comment, written by an account, once per villain.
 *
 * Reviews written before accounts existed are anonymous: they keep the name
 * the visitor typed in full_name and have no user_id.
 *
 * It lives in the rating_villain table, which the older code reaches as the
 * pivot of Villain::ratings(); as a model of its own a review has an id the
 * dashboard can link to.
 */
class Review extends Model
{
    protected $table = 'rating_villain';

    // user_id is set explicitly, never from request data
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

    /**
     * The author; null for an anonymous review and for a deleted account.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Written by a visitor before reviews needed an account.
     */
    public function isAnonymous(): bool
    {
        // A review whose account was removed for good has lost both its
        // user_id and its name: it is not anonymous, its author is gone
        return $this->user_id === null && $this->full_name !== null;
    }

    /**
     * The name shown with the review: the account's current name, or the one
     * typed on an anonymous review. Null when the account is deleted, so a
     * deleted account's name is not published any more.
     */
    public function authorName(): ?string
    {
        return $this->isAnonymous() ? $this->full_name : $this->user?->name;
    }
}
