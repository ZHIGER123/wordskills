<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionRating extends Model
{
    public $timestamps = false;
    protected $fillable = ['session_id', 'attendee_id', 'rating', 'rated_at'];
    protected $casts = ['rated_at' => 'datetime'];
    public function session(): BelongsTo { return $this->belongsTo(EventSession::class, 'session_id'); }
    public function attendee(): BelongsTo { return $this->belongsTo(Attendee::class); }
}
