<?php

namespace Tests\Feature;

use App\PraiseCatalog;
use DOMDocument;
use DOMXPath;
use Tests\TestCase;

class SocialMetadataTest extends TestCase
{
    public function test_every_public_page_has_one_complete_set_of_social_metadata(): void
    {
        $paths = ['/', '/estudios', '/el-evangelio', '/nosotros', '/alabanzas'];
        foreach (array_keys(config('content')) as $slug) {
            $paths[] = '/estudios/'.$slug;
        }
        foreach (app(PraiseCatalog::class)->all() as $song) {
            $paths[] = $song['path'];
        }
        foreach ($paths as $path) {
            $html = $this->get('https://elevangeliodecristo.com'.$path)->assertOk()->getContent();
            $xpath = $this->parse($html);
            foreach (['og:title', 'og:type', 'og:description', 'og:url', 'og:image', 'og:image:alt', 'og:site_name', 'og:locale'] as $property) {
                $nodes = $xpath->query('//head/meta[@property="'.$property.'"]');
                $this->assertSame(1, $nodes->length, $property.' on '.$path);
                $this->assertNotSame('', $nodes->item(0)->getAttribute('content'));
            }
            foreach (['og:url', 'og:image'] as $property) {
                $value = $xpath->query('//meta[@property="'.$property.'"]')->item(0)->getAttribute('content');
                $this->assertStringStartsWith('https://', $value);
            }
            $canonical = $xpath->query('//link[@rel="canonical"]')->item(0)->getAttribute('href');
            $this->assertSame(rtrim('https://elevangeliodecristo.com'.$path, '/'), $canonical);
            $this->assertSame('summary_large_image', $xpath->query('//meta[@name="twitter:card"]')->item(0)->getAttribute('content'));
        }
    }

    public function test_song_metadata_preserves_quotes_and_has_a_fallback_image(): void
    {
        foreach (app(PraiseCatalog::class)->all() as $song) {
            $xpath = $this->parse($this->get($song['path'])->assertOk()->getContent());
            $this->assertSame($song['summary'], $xpath->query('//meta[@property="og:description"]')->item(0)->getAttribute('content'));
            $image = $xpath->query('//meta[@property="og:image"]')->item(0)->getAttribute('content');
            if ($song['youtube_id']) {
                $this->assertSame('https://i.ytimg.com/vi/'.$song['youtube_id'].'/hqdefault.jpg', $image);
            } else {
                $this->assertStringEndsWith('/images/og-home-v1.jpg', $image);
            }
        }
    }

    public function test_study_metadata_uses_the_article_image_and_description(): void
    {
        $study = config('content.la-salvacion-por-gracia');
        $xpath = $this->parse($this->get('/estudios/la-salvacion-por-gracia')->assertOk()->getContent());
        $this->assertSame($study['description'], $xpath->query('//meta[@property="og:description"]')->item(0)->getAttribute('content'));
        $this->assertStringEndsWith('/images/'.$study['image'], $xpath->query('//meta[@property="og:image"]')->item(0)->getAttribute('content'));
    }

    private function parse(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($document);
    }
}
