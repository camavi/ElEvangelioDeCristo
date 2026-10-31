<?php

namespace App\Console\Commands;

use App\PraiseCatalog;
use DOMDocument;
use DOMNode;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class ImportPraiseCatalog extends Command
{
    protected $signature = 'praises:import';

    protected $description = 'Import published praises and their original URLs from elevangeliodecristo.com';

    public function handle(PraiseCatalog $catalog): int
    {
        try {
            $base = 'https://elevangeliodecristo.com';
            $list = $this->parse(Http::timeout(30)->retry(2, 500)->get($base.'/listPraise')->throw()->body());
            $songs = [];
            foreach ($list->query('//div[contains(concat(" ", normalize-space(@class), " "), " box-praise ")]') as $box) {
                $link = $list->query('.//a[@class="description"]', $box)->item(0);
                $url = $link?->getAttribute('href') ?? '';
                if (! preg_match('~^https://elevangeliodecristo\.com/praise/(\d+)/([a-z0-9-]+)$~D', $url, $matches)) {
                    throw new RuntimeException('Unexpected praise URL: '.$url);
                }
                $id = (int) $matches[1];
                $detail = $this->parse(Http::timeout(30)->retry(2, 500)->get($url)->throw()->body());
                $title = $detail->query('//div[contains(@class,"home-verse")]//h2')->item(0);
                $lyrics = $title?->parentNode;
                $presentation = $lyrics?->nextSibling;
                while ($presentation !== null && $presentation->nodeType !== XML_ELEMENT_NODE) {
                    $presentation = $presentation->nextSibling;
                }
                if ($title === null || $lyrics === null || $presentation === null) {
                    throw new RuntimeException('Missing content for praise '.$id);
                }
                $videoUrl = $detail->query('//iframe[contains(@src,"youtube.com/embed/")]')->item(0)?->getAttribute('src');
                $video = $videoUrl ? basename(parse_url($videoUrl, PHP_URL_PATH)) : null;
                if ($video !== null && ! preg_match('/^[a-zA-Z0-9_-]{11}$/D', $video)) {
                    throw new RuntimeException('Invalid YouTube ID for praise '.$id);
                }
                $lyricsHtml = '';
                foreach ($lyrics->childNodes as $child) {
                    if ($child !== $title) {
                        $lyricsHtml .= $this->clean($child);
                    }
                }
                $presentationHtml = $this->clean($presentation);
                if (trim(strip_tags($lyricsHtml)) === '' || trim(strip_tags($presentationHtml)) === '') {
                    throw new RuntimeException('Empty lyrics or presentation for praise '.$id);
                }
                $songs[] = [
                    'id' => $id,
                    'slug' => $matches[2],
                    'title' => trim($title->textContent),
                    'summary' => trim($list->query('.//a[@class="description"]//p', $box)->item(0)?->textContent ?? ''),
                    'youtube_id' => $video,
                    'lyrics_html' => trim($lyricsHtml),
                    'presentation_html' => trim($presentationHtml),
                    'original_url' => $url,
                ];
                $this->line('Imported '.$id.': '.trim($title->textContent));
            }
            if ($songs === [] || count($songs) !== count(array_unique(array_column($songs, 'id')))) {
                throw new RuntimeException('Empty catalog or duplicate praise IDs. Existing catalog preserved.');
            }
            $path = $catalog->path();
            File::ensureDirectoryExists(dirname($path));
            File::replace($path, json_encode(['source' => $base.'/listPraise', 'imported_at' => now()->toIso8601String(), 'songs' => $songs], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
            $this->info(count($songs).' praises imported. Existing public IDs and slugs preserved.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Import failed; catalog not replaced: '.$exception->getMessage());

            return self::FAILURE;
        }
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

    private function clean(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return htmlspecialchars($node->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if ($node->nodeType !== XML_ELEMENT_NODE || in_array(strtolower($node->nodeName), ['script', 'style', 'iframe', 'object', 'embed'], true)) {
            return '';
        }
        $content = '';
        foreach ($node->childNodes as $child) {
            $content .= $this->clean($child);
        }
        $tag = strtolower($node->nodeName);
        if ($tag === 'br') {
            return '<br>';
        }
        if (in_array($tag, ['p', 'h2', 'h3', 'h4', 'strong', 'em', 'b', 'i', 'ul', 'ol', 'li', 'blockquote'], true)) {
            return '<'.$tag.'>'.$content.'</'.$tag.'>';
        }

        return $content;
    }
}
