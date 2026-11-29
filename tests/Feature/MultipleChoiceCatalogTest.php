<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultipleChoiceCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_converted_catalog_has_four_distinct_translated_options_and_one_correct_answer(): void
    {
        $converted = [];
        $items = json_decode(file_get_contents(resource_path('data/bible-questions-draft.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($items as $item) {
            $this->assertNotSame('free', $item['bible_questions']['qtype']);
            if (empty($item['bible_free_answers'])) {
                continue;
            }
            $converted[] = $item['ref'];
            $this->assertSame('mcq', $item['bible_questions']['qtype']);
            $options = $item['bible_mcq_options'];
            $this->assertCount(4, $options);
            $this->assertCount(4, array_unique(array_column($options, 'option_key')));
            $this->assertSame(1, array_sum(array_column($options, 'is_correct')));
            foreach ($item['bible_question_translations'] as $translation) {
                $texts = array_map(fn (array $option): string => collect($option['bible_mcq_option_translations'])->firstWhere('lang', $translation['lang'])['option_text'], $options);
                $this->assertCount(4, array_unique(array_map(app(BibleQuiz::class)->normalize(...), $texts)));
                $this->assertNotContains('', $texts);
            }
        }
        $this->assertCount(47, $converted);
        $this->seed(BibleQuestionSeeder::class);
        $this->assertSame(0, BibleQuestion::where('qtype', 'free')->count());
        $this->assertSame(47, BibleQuestion::whereIn('ref', $converted)->where('qtype', 'mcq')->count());
        $this->assertSame(47, BibleQuestion::whereIn('ref', $converted)->has('options', '=', 4)->count());
    }

    public function test_first_adam_accepts_the_selected_short_answer_and_keeps_explanation(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $question = BibleQuestion::where('ref', 'DRAFT_EASY_001')->with(['translations', 'options'])->firstOrFail();
        $quiz = app(BibleQuiz::class);
        $run = $quiz->challengeRun([$question->id => $question->toArray()], 'easy');
        $state = $quiz->state($run);
        $this->assertSame('mcq', $state['question']['type']);
        $this->assertCount(4, $state['question']['options']);
        $this->assertContains('Adán', array_column($state['question']['options'], 'text'));
        $this->assertArrayNotHasKey('is_correct', $state['question']['options'][0]);
        $correct = $question->options->firstWhere('is_correct', true);
        $wrong = $question->options->firstWhere('is_correct', false);
        $answer = $quiz->answer($run, $question->id, $correct->option_key)['answers'][$question->id];
        $this->assertTrue($answer['correct']);
        $this->assertSame('Adán', $answer['given']);
        $this->assertSame('Pablo identifica a Adán como el primer hombre, al contrastarlo con Cristo.', $answer['message']);
        $this->assertSame('1 Corintios 15:45', $answer['verses']);
        $this->assertFalse($quiz->answer($run, $question->id, $wrong->option_key)['answers'][$question->id]['correct']);
        $this->assertSame('Adán', $question->translations->firstWhere('lang', 'es')->answer_text);
    }
}
