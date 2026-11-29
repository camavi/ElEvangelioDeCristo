<?php

namespace App;

class QuizAudio
{
    public static function root(): string
    {
        return app()->environment('local')
            ? base_path('../AudioSample/domandeAudio/audio')
            : resource_path('audio/quiz');
    }

    /** @param array<string,string> $texts
     * @return array<string,string>
     */
    public static function clips(string $ref, array $texts): array
    {
        if (! preg_match('/^[A-Za-z0-9_-]+$/D', $ref)) {
            return [];
        }
        $folder = self::root().'/'.$ref;
        $path = $folder.'/manifest.json';
        $manifest = is_file($path) ? json_decode(file_get_contents($path), true) : [];
        $urls = [];
        foreach ($texts as $key => $text) {
            $clip = $manifest['clips'][$key] ?? null;
            $source = $ref;
            $defaultSpoken = preg_replace('/(\d+):(\d+)/u', 'capítulo $1, versículo $2', $text);
            $private = ($clip['text'] ?? null) === $text
                && (($clip['private'] ?? false) || ($clip['spoken'] ?? $defaultSpoken) !== $defaultSpoken);
            if ($ref !== 'feedback' && ! $private) {
                $shared = self::root().'/_shared/'.hash('sha256', $key === 'prompt' ? "prompt\0".$text : $text).'.json';
                $candidate = is_file($shared) ? json_decode(file_get_contents($shared), true) : null;
                if (($candidate['text'] ?? null) === $text && preg_match('/^[a-f0-9-]+\.mp3$/D', $candidate['file']) && is_file(self::root().'/_shared/'.$candidate['file'])) {
                    $clip = $candidate;
                    $source = '_shared';
                }
            }
            if (($clip['text'] ?? null) === $text && preg_match('/^[A-Za-z0-9_-]+\.mp3$/D', $clip['file']) && is_file(self::root().'/'.$source.'/'.$clip['file'])) {
                $urls[$key] = route('quiz.audio', ['ref' => $source, 'file' => $clip['file']]);
            }
        }

        return $urls;
    }
}
