<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BibleQuestion extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_true' => 'boolean', 'accepted_answers' => 'array', 'tags' => 'array'];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(BibleQuestionTranslation::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(BibleQuestionOption::class)->orderBy('sort_order');
    }
}
