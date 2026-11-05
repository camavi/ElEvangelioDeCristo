<?php

namespace Database\Factories;

use App\Models\DailyReadingSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DailyReadingSetting> */
class DailyReadingSettingFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['id' => 1, 'is_public' => false];
    }
}
