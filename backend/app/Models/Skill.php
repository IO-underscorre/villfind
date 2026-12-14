<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A skill a villain has (superhuman strength, stealth…), from a fixed list
 * seeded with the application. Its name is shown as stored, in English.
 */
class Skill extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
    ];

    /**
     * The villains with the skill.
     */
    public function villains()
    {
        return $this->belongsToMany(Villain::class);
    }
}
