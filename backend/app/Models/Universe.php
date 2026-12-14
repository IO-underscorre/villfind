<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A fictional universe villains come from (Dragon Ball, Harry Potter…), from
 * a fixed list seeded with the application. Each villain belongs to one.
 */
class Universe extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * The villains of the universe.
     */
    public function villains()
    {
        return $this->hasMany(Villain::class);
    }
}
