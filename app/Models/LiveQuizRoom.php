<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LiveQuizRoom extends Model
{
    use HasFactory;

    protected $table = 'eedc_live_quiz_rooms';

    protected $guarded = ['id'];

    protected $hidden = ['run', 'players'];

    protected function casts(): array
    {
        return ['run' => 'array', 'players' => 'array', 'starts_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime', 'capacity' => 'integer', 'seconds' => 'integer'];
    }
}
