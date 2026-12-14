<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A visit to a villain's public page: one row per visitor (visitor_ip) and
 * day, which the dashboard's statistics count per month.
 */
class View extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = ['page_name', 'view_count', 'villain_id'];

    /**
     * The villain whose page was visited.
     */
    public function villain()
    {
        return $this->belongsTo(Villain::class);
    }
}
