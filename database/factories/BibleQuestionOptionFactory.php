<?php

namespace Database\Factories;

use App\Models\BibleQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

class BibleQuestionOptionFactory extends Factory
{
    public function definition(): array
    {
        return ['bible_question_id' => BibleQuestion::factory()->state(['qtype' => 'mcq']), 'option_key' => 'A', 'is_correct' => true, 'sort_order' => 1, 'translations' => ['es' => 'El Señor', 'it' => 'Il Signore', 'en' => 'The Lord']];
    }
}
