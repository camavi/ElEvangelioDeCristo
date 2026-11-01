<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BibleQuestionOption extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean', 'translations' => 'array'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(BibleQuestion::class, 'bible_question_id');
    }
}
