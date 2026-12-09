<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = ['name', 'email', 'people', 'reserved_at'];

    // reserved_at を日時として扱う（->format() が使えるようになる）
    protected function casts(): array
    {
        return [
            'reserved_at' => 'datetime',
        ];
    }

    // この予約が属しているイベント
    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}