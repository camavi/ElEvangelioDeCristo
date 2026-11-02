<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttentiveReadingQuizTest extends TestCase
{
    use RefreshDatabase;

    public function test_hard_and_expert_runs_always_include_an_attentive_reading_question_without_repeats(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        foreach (['hard', 'ultra'] as $level) {
            $detailIds = BibleQuestion::where('difficulty', $level)->where('ref', 'like', 'DETAIL_%')->pluck('id')->all();
            $this->assertCount(6, $detailIds);
            foreach (BibleQuiz::LENGTHS as $length) {
                $run = $quiz->create($level, $length);
                $this->assertCount($length, array_unique($run['ids']));
                $this->assertNotEmpty(array_intersect($detailIds, $run['ids']));
                $this->assertStringNotContainsString('lectura-atenta', json_encode($quiz->state($run)));
            }
        }
    }

    public function test_each_new_question_has_one_correct_choice_a_passage_and_an_explanation_of_the_confusion(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $questions = BibleQuestion::where('ref', 'like', 'DETAIL_%')->with(['translations', 'options'])->get();
        $this->assertCount(12, $questions);
        $quiz = app(BibleQuiz::class);
        foreach ($questions as $question) {
            $this->assertSame('mcq', $question->qtype);
            $this->assertSame('approved', $question->review_status);
            $this->assertCount(4, $question->options);
            $this->assertCount(1, $question->options->where('is_correct', true));
            $translation = $question->translations->firstWhere('lang', 'es');
            $this->assertNotEmpty($question->verses);
            $this->assertNotEmpty($translation->message);
            $run = $quiz->challengeRun([$question->id => $question->toArray()], $question->difficulty);
            foreach ($question->options as $option) {
                $feedback = $quiz->answer($run, $question->id, $option->option_key)['answers'][$question->id];
                $this->assertSame($option->is_correct, $feedback['correct']);
                $this->assertSame($translation->message, $feedback['message']);
                $this->assertSame($question->verses, $feedback['verses']);
            }
        }
        $jonah = $questions->firstWhere('ref', 'DETAIL_HARD_003');
        $this->assertSame('Jonás 2:1', $jonah->verses);
        $this->app->detectEnvironment(fn (): string => 'local');
        $this->get(route('quiz.review'))->assertOk()->assertSee('DETAIL_HARD_001')->assertSee('DETAIL_ULTRA_006');
    }
}
