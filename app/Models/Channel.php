<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Channel extends Model
{
    public $timestamps = false;
    protected $fillable = ['event_id', 'name'];
    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function rooms(): HasMany { return $this->hasMany(Room::class); }
}
