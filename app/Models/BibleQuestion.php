<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BibleQuestion extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_true' => 'boolean', 'accepted_answers' => 'array', 'tags' => 'array', 'editorial_checked_at' => 'datetime'];
    }

    public function editorialReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editorial_checked_by');
    }

    public function isEditoriallyChecked(): bool
    {
        return $this->editorial_checked_at !== null && $this->editorial_content_hash !== null && hash_equals($this->editorial_content_hash, $this->editorial_checked_hash ?? '');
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
