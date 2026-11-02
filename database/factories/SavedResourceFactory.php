<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SavedResourceFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'resource_type' => 'study', 'resource_key' => 'que-es-el-evangelio'];
    }
}
