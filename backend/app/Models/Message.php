<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A one-off message a visitor sent to a villain through the contact form on
 * its page, with the visitor's name, email and phone. The owner reads it in
 * the dashboard and replies by email; accounts write in a Conversation
 * instead.
 */
class Message extends Model
{
    use HasFactory;

    /**
     * Filled from the validated contact form.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'villain_id',
        'full_name',
        'email',
        'phone',
        'content',
    ];

    /**
     * The villain the message was sent to.
     */
    public function villain()
    {
        return $this->belongsTo(Villain::class);
    }
}
