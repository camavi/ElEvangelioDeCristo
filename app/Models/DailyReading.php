<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyReading extends Model
{
    use HasFactory;

    protected $table = 'eedc_daily_readings';

    protected $guarded = ['id'];

    public const STATUSES = ['draft' => 'Borrador', 'review' => 'En revisión', 'approved' => 'Aprobada'];

    public const CONTENT_FIELDS = ['theme', 'title', 'verse_text', 'reference', 'translation', 'reflection', 'takeaway'];

    protected function casts(): array
    {
        return ['source' => 'array', 'approved_at' => 'datetime'];
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', 'approved')->whereNotNull('approved_at')->whereColumn('approved_hash', 'content_hash');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved' && $this->approved_at !== null && hash_equals($this->content_hash, $this->approved_hash ?? '');
    }

    public function contentHash(): string
    {
        return hash('sha256', json_encode($this->only(self::CONTENT_FIELDS), JSON_THROW_ON_ERROR));
    }

    public function audioFile(): ?string
    {
        if (! preg_match('/^\d{2}-\d{2}$/', $this->month_day)) {
            return null;
        }
        $directory = config('filesystems.disks.daily_audio.root');
        $manifestPath = $directory.'/'.$this->month_day.'.json';
        if (! is_file($manifestPath)) {
            return null;
        }
        $manifest = json_decode(file_get_contents($manifestPath), true);
        if (! is_array($manifest) || ($manifest['status'] ?? null) !== 'approved'
            || ! is_string($manifest['reading_hash'] ?? null) || ! is_string($manifest['file'] ?? null)
            || ! hash_equals($this->contentHash(), $manifest['reading_hash'])
            || ! preg_match('/^'.preg_quote($this->month_day, '/').'-[a-f0-9]{32}\.mp3$/', $manifest['file'])) {
            return null;
        }
        $file = $directory.'/'.$manifest['file'];

        return is_file($file) ? $file : null;
    }

    public function wordCount(): int
    {
        return preg_match_all('/[\p{L}\p{N}]+(?:[’\x{0027}-][\p{L}\p{N}]+)*/u', $this->reflection);
    }

    /** @return list<string> */
    public function paragraphs(): array
    {
        return preg_split('/\R\s*\R/u', trim($this->reflection), flags: PREG_SPLIT_NO_EMPTY);
    }
}
