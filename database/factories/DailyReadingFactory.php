<?php

namespace Database\Factories;

use App\Models\DailyReading;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DailyReading> */
class DailyReadingFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $items = json_decode(file_get_contents(resource_path('data/daily-readings.json')), true, flags: JSON_THROW_ON_ERROR);
        $item = $items[0];
        $reading = new DailyReading($item);

        return $item + ['status' => 'draft', 'content_hash' => $reading->contentHash()];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => 'approved', 'approved_hash' => (new DailyReading($attributes))->contentHash(), 'content_hash' => (new DailyReading($attributes))->contentHash(), 'approved_at' => now()]);
    }
}
