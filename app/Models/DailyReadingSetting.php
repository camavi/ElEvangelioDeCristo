<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyReadingSetting extends Model
{
    use HasFactory;

    protected $table = 'eedc_daily_reading_settings';

    protected $fillable = ['id', 'is_public', 'fallback_reading_id', 'updated_by'];

    public $incrementing = false;

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }
}
