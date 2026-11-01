<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class BibleQuestionFactory extends Factory
{
    public function definition(): array
    {
        return ['ref' => fake()->unique()->bothify('TEST_########'), 'qtype' => 'free', 'difficulty' => 'easy', 'category' => 'Creation', 'testament' => 'OT', 'verses' => 'Genesis 1:1', 'is_active' => true, 'accepted_answers' => [['answer' => 'dios', 'is_primary' => 1]], 'tags' => ['creation']];
    }
}
