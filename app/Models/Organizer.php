<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organizer extends Authenticatable
{
    protected $table = 'organizers';
    protected $fillable = ['name', 'slug', 'email', 'password_hash'];
    protected $hidden = ['password_hash'];

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
