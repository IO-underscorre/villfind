<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;
use App\Models\Villain;

/**
 * Who may write a review. Changing or deleting one needs no check here: the
 * account reaches only its own reviews, through User::reviews().
 */
class ReviewPolicy
{
    /**
     * Any account may review a villain, except its owner. The routes already
     * require a verified address.
     */
    public function create(User $user, Villain $villain): bool
    {
        return $villain->user_id !== $user->id;
    }
}
