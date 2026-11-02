<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttempt extends Model
{
    use HasFactory;

    protected $table = 'eedc_quiz_attempts';

    protected $hidden = ['question_snapshot', 'answers'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['challenge_opponent' => 'array', 'question_snapshot' => 'array', 'answers' => 'array', 'score' => 'integer', 'question_count' => 'integer', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function percentage(): int
    {
        return $this->question_count > 0 ? (int) round($this->score / $this->question_count * 100) : 0;
    }
}
