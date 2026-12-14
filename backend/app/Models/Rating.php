<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A star rating, from 1 to 5: five fixed rows, whose value a review points to
 * through rating_villain.
 */
class Rating extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'value',
    ];

    /**
     * The villains reviewed with this many stars, with the review's fields on
     * the pivot.
     */
    public function villains()
    {
        return $this->belongsToMany(Villain::class)->withPivot('id', 'villain_id', 'rating_id', 'full_name', 'content', 'created_at')->withTimestamps();
    }
}
