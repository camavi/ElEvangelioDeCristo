<?php

namespace Tests\Feature;

use App\Models\DailyReading;
use App\Models\DailyReadingSetting;
use Carbon\CarbonImmutable;
use Database\Seeders\DailyReadingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyReadingCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_annual_collection_covers_every_day_with_complete_sourced_reflections(): void
    {
        $items = json_decode(file_get_contents(resource_path('data/daily-readings.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(365, $items);
        $this->assertCount(365, array_unique(array_column($items, 'title')));
        $date = CarbonImmutable::create(2025, 1, 1);
        foreach ($items as $item) {
            $this->assertSame($date->format('m-d'), $item['month_day']);
            $reading = new DailyReading($item);
            $this->assertGreaterThanOrEqual(150, $reading->wordCount(), $item['month_day']);
            $this->assertLessThanOrEqual(220, $reading->wordCount(), $item['month_day']);
            $this->assertCount(3, $reading->paragraphs());
            $this->assertContains(count($item['source']['verses']), [1, 2]);
            $this->assertSame(implode(' ', array_column($item['source']['verses'], 'text')), $item['verse_text']);
            $this->assertSame('Reina-Valera 1960', $item['translation']);
            $this->assertSame($item['translation'], $item['source']['edition']);
            $this->assertStringStartsWith('https://github.com/dscottpi/bibles/blob/', $item['source']['url']);
            $date = $date->addDay();
        }
    }

    public function test_import_creates_private_drafts_and_preserves_editorial_changes_on_reimport(): void
    {
        $this->seed(DailyReadingSeeder::class);
        $this->assertSame(365, DailyReading::count());
        $this->assertSame(0, DailyReading::approved()->count());
        $this->assertFalse(DailyReadingSetting::find(1)->is_public);
        $reading = DailyReading::first();
        $reading->title = 'Un título revisado personalmente';
        $reading->forceFill(['status' => 'approved', 'content_hash' => $reading->contentHash(), 'approved_hash' => $reading->contentHash(), 'approved_at' => now()])->save();
        DailyReadingSetting::find(1)->update(['is_public' => true, 'fallback_reading_id' => $reading->id]);
        $this->seed(DailyReadingSeeder::class);
        $this->assertSame(365, DailyReading::count());
        $this->assertSame('Un título revisado personalmente', $reading->fresh()->title);
        $this->assertTrue($reading->fresh()->isApproved());
        $this->assertTrue(DailyReadingSetting::find(1)->is_public);
    }
}
