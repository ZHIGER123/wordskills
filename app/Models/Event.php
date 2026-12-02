<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    public $timestamps = false;
    protected $fillable = ['organizer_id', 'name', 'slug', 'date'];
    protected $casts = ['date' => 'date:Y-m-d'];

    public function organizer(): BelongsTo { return $this->belongsTo(Organizer::class); }
    public function channels(): HasMany { return $this->hasMany(Channel::class); }
    public function tickets(): HasMany { return $this->hasMany(EventTicket::class, 'event_id'); }
    public function ratings(): HasMany { return $this->hasMany(EventRating::class); }
}
