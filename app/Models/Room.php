<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    public $timestamps = false;
    protected $fillable = ['channel_id', 'name', 'capacity'];
    public function channel(): BelongsTo { return $this->belongsTo(Channel::class); }
    public function sessions(): HasMany { return $this->hasMany(EventSession::class, 'room_id'); }
}
