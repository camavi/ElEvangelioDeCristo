<?php

namespace App\Console\Commands;

use App\Models\DailyReading;
use Illuminate\Console\Command;

class ExportDailyAudioReadings extends Command
{
    protected $signature = 'daily:studio-export';

    protected $description = 'Export local daily readings to the local audio studio';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('This command is available only in the local environment.');

            return self::FAILURE;
        }
        $readings = DailyReading::orderBy('month_day')->get()->map(fn (DailyReading $reading): array => [
            'day' => $reading->month_day, 'title' => $reading->title,
            'theme' => $reading->theme, 'verse' => $reading->verse_text,
            'reference' => $reading->reference, 'translation' => $reading->translation, 'reflection' => $reading->reflection,
            'status' => $reading->status, 'hash' => $reading->contentHash(),
        ]);
        $this->line(json_encode($readings, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
