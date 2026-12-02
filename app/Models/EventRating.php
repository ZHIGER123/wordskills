<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRating extends Model
{
    public $timestamps = false;
    protected $fillable = ['event_id', 'attendee_id', 'rating', 'comment', 'rated_at'];
    protected $casts = ['rated_at' => 'datetime'];
    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function attendee(): BelongsTo { return $this->belongsTo(Attendee::class); }
}
