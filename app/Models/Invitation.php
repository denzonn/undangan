<?php

namespace App\Models;

use App\Support\Uploads;
use Illuminate\Database\Eloquent\Model;

class Invitation extends Model
{
    protected $fillable = ['slug', 'token', 'template', 'data', 'options', 'user_id'];

    protected $casts = ['data' => 'array', 'options' => 'array'];

    public function rsvps()
    {
        return $this->hasMany(Rsvp::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Hapus undangan beserta file upload-nya (RSVP ikut terhapus lewat cascade FK). */
    public function hapus(): void
    {
        foreach (collect($this->data)->flatMap(fn ($v) => Uploads::in($v)) as $u) {
            Uploads::delete($u);
        }
        $this->delete();
    }
}
