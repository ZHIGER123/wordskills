<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendee extends Model
{
    public $timestamps = false;
    protected $fillable = ['firstname', 'lastname', 'username', 'email', 'registration_code', 'login_token'];
    protected $hidden = ['registration_code', 'login_token'];
    public function registrations(): HasMany { return $this->hasMany(Registration::class); }
}
