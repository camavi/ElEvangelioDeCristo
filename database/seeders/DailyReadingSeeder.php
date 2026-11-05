<?php

namespace Database\Seeders;

use App\Models\DailyReading;
use App\Models\DailyReadingSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class DailyReadingSeeder extends Seeder
{
    public function run(): void
    {
        $items = json_decode(file_get_contents(resource_path('data/daily-readings.json')), true, flags: JSON_THROW_ON_ERROR);
        if (count($items) !== 365 || count(array_unique(array_column($items, 'month_day'))) !== 365) {
            throw new RuntimeException('The annual collection must contain 365 distinct dates.');
        }
        DB::transaction(function () use ($items): void {
            DailyReadingSetting::firstOrCreate(['id' => 1], ['is_public' => false]);
            foreach ($items as $item) {
                Validator::make($item, ['month_day' => ['required', 'date_format:m-d'], 'theme' => ['required', 'string', 'max:100'], 'title' => ['required', 'string', 'max:150'], 'verse_text' => ['required', 'string'], 'reference' => ['required', 'string'], 'translation' => ['required', 'string'], 'reflection' => ['required', 'string'], 'takeaway' => ['required', 'string']])->validate();
                if ($item['month_day'] === '02-29') {
                    throw new RuntimeException('The annual cycle reserves February 29 separately.');
                }
                $reading = new DailyReading(collect($item)->only(['month_day', ...DailyReading::CONTENT_FIELDS, 'source'])->all());
                if ($reading->wordCount() < 150 || $reading->wordCount() > 220 || count($reading->paragraphs()) !== 3) {
                    throw new RuntimeException('Invalid reflection length: '.$item['month_day']);
                }
                DailyReading::firstOrCreate(['month_day' => $item['month_day']], $reading->only(['month_day', ...DailyReading::CONTENT_FIELDS, 'source']) + ['status' => 'draft', 'content_hash' => $reading->contentHash()]);
            }
        });
    }
}
