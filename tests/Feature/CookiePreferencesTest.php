<?php

namespace Tests\Feature;

use App\Models\SavedResource;
use App\Models\User;
use App\PraiseCatalog;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CookiePreferencesTest extends TestCase
{
    use RefreshDatabase;

    private function parse(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function assertNoOptionalResources(DOMXPath $xpath): void
    {
        foreach ($xpath->query('//img[@src] | //script[@src] | //iframe[@src] | //link[@rel="stylesheet" or @rel="preconnect" or @rel="preload"]') as $node) {
            $url = $node->getAttribute('src') ?: $node->getAttribute('href');
            $this->assertNotContains(parse_url($url, PHP_URL_HOST), ['i.ytimg.com', 'www.youtube.com', 'www.youtube-nocookie.com', 'fonts.googleapis.com', 'fonts.gstatic.com'], $url);
        }
        $this->assertSame(0, $xpath->query('//iframe')->length);
    }

    public function test_preferences_are_available_sitewide_and_youtube_is_not_preloaded(): void
    {
        $song = app(PraiseCatalog::class)->all()->firstWhere('id', 14);
        foreach ([route('home'), route('music'), $song['path'], route('cookies'), route('quiz'), route('live.index')] as $path) {
            $xpath = $this->parse($this->get($path)->assertOk()->getContent());
            $this->assertNoOptionalResources($xpath);
            $this->assertSame(1, $xpath->query('//dialog[@id="cookie-preferences"]')->length);
            $this->assertSame(1, $xpath->query('//section[@data-cookie-banner]')->length);
            $this->assertSame(0, $xpath->query('//dialog[@id="cookie-preferences"]//input[@name="media"][@checked]')->length);
            $this->assertSame(2, $xpath->query('//button[@data-cookie-reject]')->length);
            $this->assertSame(1, $xpath->query('//button[@data-cookie-accept]')->length);
            $this->assertSame(1, $xpath->query('//footer//button[@data-cookie-settings]')->length);
        }
        $music = $this->parse($this->get(route('music'))->assertOk()->getContent());
        $this->assertGreaterThan(0, $music->query('//img[@data-consent-src]')->length);
    }

    public function test_saved_song_images_also_wait_for_consent(): void
    {
        $user = User::factory()->create();
        SavedResource::factory()->create(['user_id' => $user->id, 'resource_type' => 'praise', 'resource_key' => '14']);
        $xpath = $this->parse($this->actingAs($user)->get(route('account.saved'))->assertOk()->getContent());
        $this->assertNoOptionalResources($xpath);
        $this->assertGreaterThan(0, $xpath->query('//img[@data-consent-src]')->length);
    }

    public function test_footer_has_grouped_navigation_and_real_cookie_links(): void
    {
        $xpath = $this->parse($this->get(route('home'))->assertOk()->getContent());
        $this->assertSame(1, $xpath->query('//footer[contains(@class,"site-footer")]')->length);
        $this->assertSame(2, $xpath->query('//footer//nav')->length);
        foreach (['gospel', 'studies', 'music', 'quiz', 'live.index', 'about', 'dashboard', 'cookies'] as $name) {
            $this->assertGreaterThan(0, $xpath->query('//footer//a[@href="'.route($name).'"]')->length, $name);
        }
        $this->get(route('cookies'))->assertOk()->assertSee('6 meses')->assertSee('sessionStorage')->assertSee('youtube-nocookie.com');
    }

    public function test_brand_fonts_are_local_and_their_licenses_are_bundled(): void
    {
        $css = file_get_contents(public_path('css/fonts.css'));
        $this->assertStringNotContainsString('https://', $css);
        $this->assertStringContainsString("font-family: 'Inter'", $css);
        $this->assertStringContainsString("font-family: 'Libre Caslon Display'", $css);
        foreach (['inter-400-700.woff2', 'libre-caslon-display-400.woff2'] as $file) {
            $this->assertSame('wOF2', file_get_contents(public_path('fonts/'.$file), offset: 0, length: 4));
        }
        foreach (['inter-OFL.txt', 'libre-caslon-display-OFL.txt'] as $file) {
            $this->assertStringContainsString('SIL OPEN FONT LICENSE', file_get_contents(public_path('fonts/'.$file)));
        }
    }
}
