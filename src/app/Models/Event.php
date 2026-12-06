<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = ['title', 'location', 'description'];

    // このイベントについている予約（1つのイベントに予約がたくさん）
    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }
}