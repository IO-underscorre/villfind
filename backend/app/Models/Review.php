<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A client's review of a villain: a star rating (rating_id, a row of
 * ratings) with an optional comment, written by an account, once per villain.
 *
 * Reviews written before accounts existed are anonymous: they keep the name
 * the visitor typed in full_name and have no user_id.
 *
 * It lives in the rating_villain table, which the search reaches as the
 * pivot of Villain::ratings(); as a model of its own a review has an id the
 * dashboard and the admin area can point to.
 */
class Review extends Model
{
    protected $table = 'rating_villain';

    /**
     * Filled from validated input. user_id is set explicitly, never from a
     * request.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'villain_id',
        'rating_id',
        'full_name',
        'content',
    ];

    /**
     * The villain reviewed; null once it left the showcase.
     */
    public function villain(): BelongsTo
    {
        return $this->belongsTo(Villain::class);
    }

    /**
     * The stars given, as a Rating whose value is 1 to 5.
     */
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
     * Whether a visitor wrote it before reviews needed an account. A review
     * whose account was removed for good has lost both its user_id and its
     * name: it is not anonymous, its author is gone.
     */
    public function isAnonymous(): bool
    {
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
