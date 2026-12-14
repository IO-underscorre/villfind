<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A service villains offer to clients (supplies, revenge…), from a fixed list
 * seeded with the application. Its name is shown as stored, in English.
 */
class Service extends Model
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
     * The villains that offer the service.
     */
    public function villains()
    {
        return $this->belongsToMany(Villain::class);
    }
}
