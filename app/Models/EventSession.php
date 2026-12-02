<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventSession extends Model
{
    protected $table = 'sessions';
    public $timestamps = false;
    protected $fillable = ['room_id', 'title', 'description', 'speaker', 'start', 'end', 'type', 'cost'];
    protected $casts = ['start' => 'datetime:Y-m-d H:i:s', 'end' => 'datetime:Y-m-d H:i:s'];
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function registrations(): BelongsToMany { return $this->belongsToMany(Registration::class, 'session_registrations', 'session_id', 'registration_id'); }
    public function ratings(): HasMany { return $this->hasMany(SessionRating::class, 'session_id'); }
}
