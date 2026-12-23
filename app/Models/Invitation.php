<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invitation extends Model
{
    protected $fillable = ['slug', 'token', 'template', 'data', 'options'];

    protected $casts = ['data' => 'array', 'options' => 'array'];

    public function rsvps()
    {
        return $this->hasMany(Rsvp::class);
    }
}
