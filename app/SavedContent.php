<?php

namespace App;

use Illuminate\Support\Collection;

class SavedContent
{
    private ?Collection $songs = null;

    public function __construct(private PraiseCatalog $catalog) {}

    public function resolve(string $type, string $key): ?array
    {
        if ($type === 'study') {
            $studies = config('content');
            if (! isset($studies[$key])) {
                return null;
            }
            $study = $studies[$key];

            return ['type' => 'study', 'key' => $key, 'title' => $study['title'], 'description' => $study['description'], 'url' => route('study', $key), 'image' => asset('images/'.$study['image'])];
        }
        if ($type === 'praise' && ctype_digit($key)) {
            $this->songs ??= $this->catalog->all();
            $song = $this->songs->firstWhere('id', (int) $key);
            if ($song === null) {
                return null;
            }

            return ['type' => 'praise', 'key' => (string) $song['id'], 'title' => $song['title'], 'description' => $song['summary'], 'url' => url($song['path']), 'image' => $song['youtube_id'] ? 'https://i.ytimg.com/vi/'.$song['youtube_id'].'/hqdefault.jpg' : asset('images/sea.jpg')];
        }

        return null;
    }
}
