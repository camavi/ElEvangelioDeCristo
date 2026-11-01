<?php

namespace Database\Factories;

use App\Models\BibleQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

class BibleQuestionTranslationFactory extends Factory
{
    public function definition(): array
    {
        return ['bible_question_id' => BibleQuestion::factory(), 'lang' => 'es', 'title' => 'La creación', 'prompt' => fake()->unique()->sentence().' ¿Quién creó los cielos y la tierra?', 'answer_text' => 'Dios creó los cielos y la tierra.', 'message' => 'La creación comienza con Dios.', 'hint' => 'Lee el primer versículo de la Biblia.'];
    }
}
