<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class QuizAttemptFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'run_uuid' => (string) Str::uuid(), 'difficulty' => 'easy', 'question_count' => 5, 'score' => 3, 'answers' => [], 'started_at' => now()->subMinutes(4), 'completed_at' => now()];
    }
}
