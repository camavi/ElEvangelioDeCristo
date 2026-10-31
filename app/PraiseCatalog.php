<?php

namespace App;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PraiseCatalog
{
    public function path(): string
    {
        return resource_path('data/praises.json');
    }

    public function all(): Collection
    {
        $catalog = json_decode(file_get_contents($this->path()), true, flags: JSON_THROW_ON_ERROR);

        return collect($catalog['songs'])->map(function (array $song): array {
            $song['path'] = '/praise/'.$song['id'].'/'.$song['slug'];

            return $song;
        });
    }

    public function find(int $id): ?array
    {
        return $this->all()->firstWhere('id', $id);
    }

    public function search(string $query): Collection
    {
        $needle = Str::lower(Str::ascii($query));

        return $this->all()->filter(fn (array $song): bool => str_contains(
            Str::lower(Str::ascii($song['title'].' '.$song['summary'].' '.html_entity_decode(strip_tags($song['lyrics_html'])))),
            $needle
        ))->values();
    }
}
