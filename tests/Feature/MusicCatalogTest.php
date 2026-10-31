<?php

namespace Tests\Feature;

use App\PraiseCatalog;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MusicCatalogTest extends TestCase
{
    public function test_all_original_song_urls_render_with_their_content(): void
    {
        $catalog = app(PraiseCatalog::class);
        $this->assertCount(20, $catalog->all());
        $this->assertCount(19, $catalog->all()->whereNotNull('youtube_id'));

        foreach ($catalog->all() as $song) {
            $response = $this->get($song['path']);
            $response->assertOk()->assertSee($song['title'])
                ->assertSee($song['original_url'])
                ->assertSee('content="'.e($song['summary']).'"', false)
                ->assertSee($song['lyrics_html'], false)
                ->assertSee($song['presentation_html'], false)
                ->assertDontSee('<iframe', false);
            if ($song['youtube_id']) {
                $response->assertSee('data-youtube="'.$song['youtube_id'].'"', false);
            }
        }
    }

    public function test_legacy_links_and_noncanonical_slugs_redirect_permanently(): void
    {
        $this->get('/listPraise')->assertStatus(301)->assertRedirect('/alabanzas');
        foreach (app(PraiseCatalog::class)->all() as $song) {
            $this->get('/praise/'.$song['id'])->assertStatus(301)->assertRedirect($song['path']);
        }
        $this->get('/praise/14/titulo-anterior')->assertStatus(301)->assertRedirect('/praise/14/mi-roca-es-cristo');
        $this->get('/praise/014/mi-roca-es-cristo')->assertStatus(301)->assertRedirect('/praise/14/mi-roca-es-cristo');
        $this->get('/praise/999999/desconocido')->assertNotFound();
        $this->get('/praise/no-es-id')->assertNotFound();
    }

    public function test_search_is_accent_insensitive_paginated_and_escaped(): void
    {
        $this->get('/alabanzas')->assertOk()->assertSee('20 canciones')->assertSee('page=2', false);
        $this->get('/alabanzas?page=3')->assertOk()->assertSee('Alas como de Águilas');
        $this->get('/alabanzas?q=PROTEGEME')->assertOk()->assertSee('Protégeme, Abba')->assertDontSee('/praise/14/mi-roca-es-cristo');
        $this->get('/alabanzas?q=zzzzzzzz')->assertOk()->assertSee('No encontramos esa alabanza');
        $this->get('/alabanzas?q=%3Cscript%3Ealert(1)%3C%2Fscript%3E')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/alabanzas?q[]=invalid')->assertSessionHasErrors('q');
        $this->get('/alabanzas?page=-1')->assertSessionHasErrors('page');
    }

    public function test_a_song_without_youtube_still_has_lyrics_and_presentation(): void
    {
        $song = app(PraiseCatalog::class)->find(26);
        $this->get($song['path'])->assertOk()->assertSee('Letra de la canción')
            ->assertSee('Detrás de la canción')->assertDontSee('data-youtube=', false)
            ->assertDontSee('Ver en YouTube');
    }

    public function test_import_sanitizes_external_html_and_preserves_existing_catalog_on_failure(): void
    {
        $temporaryResourcePath = storage_path('framework/testing/praise-import-'.uniqid());
        File::ensureDirectoryExists($temporaryResourcePath);
        $this->partialMock(PraiseCatalog::class, function ($mock) use ($temporaryResourcePath): void {
            $mock->shouldReceive('path')->andReturn($temporaryResourcePath.'/praises.json');
        });

        try {
            Http::preventStrayRequests();
            Http::fake([
                'https://elevangeliodecristo.com/listPraise' => Http::sequence()->push('<div class="box-praise"><a class="description" href="https://elevangeliodecristo.com/praise/7/el-evangelio"><h3>El Evangelio</h3><p>Presentación breve</p></a></div>')->push('<html>Maintenance</html>'),
                'https://elevangeliodecristo.com/praise/7/el-evangelio' => Http::response('<div class="home-verse"><iframe src="https://www.youtube.com/embed/hPQOQ2ntnGY"></iframe><div><div><h2>El Evangelio</h2><p onclick="alert(1)">Primera línea<br>Segunda línea</p><script>alert(1)</script><a href="javascript:alert(1)">Texto</a></div><div><p style="color:red">Una presentación <strong>con fe</strong>.</p></div></div></div>'),
            ]);
            $this->artisan('praises:import')->assertSuccessful();
            $path = $temporaryResourcePath.'/praises.json';
            $imported = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
            $song = $imported['songs'][0];
            $this->assertSame(7, $song['id']);
            $this->assertSame('el-evangelio', $song['slug']);
            $this->assertSame('hPQOQ2ntnGY', $song['youtube_id']);
            $this->assertStringContainsString('Primera línea<br>Segunda línea', $song['lyrics_html']);
            $this->assertStringNotContainsString('script', $song['lyrics_html']);
            $this->assertStringNotContainsString('onclick', $song['lyrics_html']);
            $this->assertStringNotContainsString('href', $song['lyrics_html']);
            $this->assertStringNotContainsString('style=', $song['presentation_html']);
            $this->assertStringContainsString('<strong>con fe</strong>', $song['presentation_html']);
            $previous = File::get($path);
            $this->artisan('praises:import')->assertFailed();
            $this->assertSame($previous, File::get($path));
        } finally {
            File::deleteDirectory($temporaryResourcePath);
        }
    }
}
