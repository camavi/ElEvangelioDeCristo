<?php

namespace Tests\Feature;

use App\Models\DailyReading;
use App\Models\DailyReadingSetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DailyReadingAudioTest extends TestCase
{
    use RefreshDatabase;

    private string $audioPath;

    protected function setUp(): void
    {
        parent::setUp();
        $path = storage_path('framework/testing/daily-audio-'.bin2hex(random_bytes(8)));
        $this->audioPath = $path;
        File::ensureDirectoryExists($path);
        config(['filesystems.disks.daily_audio.root' => $path]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->audioPath);
        parent::tearDown();
    }

    private function prepareAudio(DailyReading $reading): void
    {
        $name = $reading->month_day.'-'.str_repeat('a', 32).'.mp3';
        file_put_contents($this->audioPath.'/'.$name, 'ID3test');
        file_put_contents($this->audioPath.'/'.$reading->month_day.'.json', json_encode(['status' => 'approved', 'reading_hash' => $reading->contentHash(), 'file' => $name], JSON_THROW_ON_ERROR));
    }

    public function test_approved_audio_stays_private_and_admin_can_listen(): void
    {
        $item = json_decode(file_get_contents(resource_path('data/daily-readings.json')), true)[0];
        $reading = DailyReading::create($item + ['content_hash' => str_repeat('a', 64)]);
        $this->prepareAudio($reading);
        $url = route('daily.audio', ['day' => '01-01']);
        $this->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create(['email' => 'ccamavi@gmail.com']))->get($url)->assertOk()->assertHeader('Content-Type', 'audio/mpeg')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get(route('daily', ['date' => '2026-01-01']))->assertOk()->assertSee('Escuchar la reflexión')->assertSee('preload="none"', false);
        $this->withHeader('Range', 'bytes=0-2')->get($url)->assertStatus(206);
    }

    public function test_public_audio_only_follows_the_published_reading_and_disappears_after_a_text_change(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-01 12:00:00', 'Europe/Rome'));
        $item = json_decode(file_get_contents(resource_path('data/daily-readings.json')), true)[0];
        $reading = new DailyReading($item);
        $reading->forceFill(['status' => 'approved', 'content_hash' => $reading->contentHash(), 'approved_hash' => $reading->contentHash(), 'approved_at' => now()])->save();
        DailyReadingSetting::factory()->create(['is_public' => true, 'fallback_reading_id' => $reading->id]);
        $this->prepareAudio($reading);
        $this->get(route('daily.audio', ['day' => '01-01']))->assertOk();
        $this->get(route('daily.audio', ['day' => '01-02']))->assertNotFound();
        $reading->update(['title' => 'Un título que ha cambiado']);
        $this->get(route('daily.audio', ['day' => '01-01']))->assertNotFound();
        $this->travelBack();
    }

    public function test_unapproved_or_unsafe_audio_manifests_are_rejected(): void
    {
        $item = json_decode(file_get_contents(resource_path('data/daily-readings.json')), true)[0];
        $reading = DailyReading::create($item + ['content_hash' => str_repeat('a', 64)]);
        $path = $this->audioPath.'/01-01.json';
        foreach ([['status' => 'generated', 'file' => '01-01-'.str_repeat('a', 32).'.mp3'], ['status' => 'approved', 'file' => '../../../.env'], ['status' => 'approved', 'file' => ['invalid']]] as $bad) {
            file_put_contents($path, json_encode($bad + ['reading_hash' => $reading->contentHash()]));
            $this->assertNull($reading->audioFile());
        }
    }
}
