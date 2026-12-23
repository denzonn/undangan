<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// plan, is_admin, blocked_at sengaja tidak fillable: hanya diubah admin lewat forceFill().
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['plan' => 'gratis', 'is_admin' => false];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'blocked_at' => 'datetime',
        ];
    }

    public function invitations()
    {
        return $this->hasMany(Invitation::class);
    }

    /** Kunci paket efektif ('gratis'|'premium'); admin selalu tanpa batas. */
    public function paketKey(): string
    {
        return $this->is_admin || $this->plan === 'premium' ? 'premium' : 'gratis';
    }

    /** Batas paket dari config/undangan.php. */
    public function paket(): array
    {
        return config('undangan.paket')[$this->paketKey()];
    }
}
