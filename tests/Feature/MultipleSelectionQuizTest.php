<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use App\Models\BibleQuestionOption;
use App\Models\BibleQuestionTranslation;
use App\Models\LiveQuizRoom;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MultipleSelectionQuizTest extends TestCase
{
    use RefreshDatabase;

    private function question(): BibleQuestion
    {
        $question = BibleQuestion::factory()->create(['qtype' => 'multi_select', 'tags' => ['multi-select']]);
        BibleQuestionTranslation::factory()->create(['bible_question_id' => $question->id]);
        foreach (['A', 'B', 'C', 'D'] as $index => $key) {
            BibleQuestionOption::factory()->create(['bible_question_id' => $question->id, 'option_key' => $key, 'is_correct' => in_array($key, ['A', 'C'], true), 'sort_order' => $index + 1, 'translations' => ['es' => 'Opción '.$key]]);
        }

        return $question->load(['translations', 'options']);
    }

    public function test_only_the_complete_correct_set_scores_for_every_catalog_question(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $questions = BibleQuestion::where('qtype', 'multi_select')->where('ref', 'like', 'MULTI_%')->with(['translations', 'options'])->get();
        $expectedKeys = ['MULTI_EASY_001' => ['A', 'C'], 'MULTI_EASY_002' => ['B', 'D'], 'MULTI_MEDIUM_001' => ['A', 'C', 'D'], 'MULTI_MEDIUM_002' => ['A', 'B'], 'MULTI_HARD_001' => ['B', 'C', 'D'], 'MULTI_HARD_002' => ['A', 'C'], 'MULTI_ULTRA_001' => ['A', 'B'], 'MULTI_ULTRA_002' => ['A', 'C']];
        $this->assertCount(8, $questions);
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            $this->assertCount(2, $questions->where('difficulty', $level));
        }
        foreach ($questions as $question) {
            $keys = $question->options->pluck('option_key')->all();
            $this->assertCount(4, $keys);
            $this->assertSame($expectedKeys[$question->ref], $question->options->where('is_correct', true)->pluck('option_key')->all());
            $run = $quiz->challengeRun([$question->id => $question->toArray()], $question->difficulty);
            $public = $quiz->state($run)['question'];
            $this->assertSame('multi_select', $public['type']);
            $this->assertArrayNotHasKey('is_correct', $public['options'][0]);
            $correctSets = 0;
            for ($mask = 1; $mask < 16; $mask++) {
                $selected = array_values(array_filter($keys, fn (string $key, int $index): bool => (bool) ($mask & (1 << $index)), ARRAY_FILTER_USE_BOTH));
                $answer = $quiz->answer($run, $question->id, json_encode(array_reverse($selected)))['answers'][$question->id];
                $this->assertSame($selected === $expectedKeys[$question->ref], $answer['correct']);
                $this->assertSame($selected, $answer['given_keys']);
                $correctSets += (int) $answer['correct'];
            }
            $this->assertSame(1, $correctSets);
        }
    }

    public function test_empty_repeated_foreign_and_malformed_selections_are_rejected(): void
    {
        $question = $this->question();
        $quiz = app(BibleQuiz::class);
        $run = $quiz->challengeRun([$question->id => $question->toArray()], 'easy');
        foreach (['[]', '{}', 'null', '"A"', 'A', '["A","A"]', '["A","foreign"]', '[1,"C"]', '[["A"],"C"]', '{"chosen":"A"}'] as $answer) {
            try {
                $quiz->answer($run, $question->id, $answer);
                $this->fail('Malformed multiple selection was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('answer', $exception->errors());
            }
        }
    }

    public function test_api_keeps_partial_selection_wrong_and_does_not_allow_replacing_it(): void
    {
        foreach (range(1, 5) as $number) {
            $this->question();
        }
        $state = $this->postJson(route('quiz.start'), ['difficulty' => 'easy', 'length' => 5])->assertOk()->assertJsonPath('question.type', 'multi_select')->json();
        $base = '/preguntas-biblicas/partidas/'.$state['token'];
        $id = $state['question']['id'];
        $this->postJson($base.'/respuesta', ['question_id' => $id, 'answer' => '[]'])->assertUnprocessable();
        $this->postJson($base.'/respuesta', ['question_id' => $id, 'answer' => '["A"]', 'score' => 100])->assertOk()->assertJsonPath('feedback.correct', false)->assertJsonPath('feedback.given_keys', ['A'])->assertJsonPath('feedback.answer', 'Opción A · Opción C');
        $this->postJson($base.'/respuesta', ['question_id' => $id, 'answer' => '["C","A"]'])->assertOk()->assertJsonPath('feedback.correct', false)->assertJsonPath('feedback.given_keys', ['A']);
        $this->getJson($base)->assertOk()->assertJsonPath('feedback.given_keys', ['A']);
        $this->postJson($base.'/siguiente', ['question_id' => $id])->assertOk()->assertJsonPath('score', 0);
    }

    public function test_live_grades_full_partial_and_unanswered_selections_at_the_deadline(): void
    {
        $this->freezeTime();
        $question = $this->question();
        $run = app(BibleQuiz::class)->challengeRun([$question->id => $question->toArray()], 'easy');
        $room = LiveQuizRoom::factory()->create(['run' => $run, 'starts_at' => now(), 'expires_at' => now()->addSeconds(35), 'players' => ['full' => ['name' => 'Completa', 'host' => false, 'answers' => []], 'partial' => ['name' => 'Parcial', 'host' => false, 'answers' => []], 'absent' => ['name' => 'Sin respuesta', 'host' => false, 'answers' => []]]]);
        $data = ['index' => 0, 'question_id' => $question->id, 'answer' => '["C","A"]'];
        $this->withSession(['live_members' => [$room->id => 'full']])->postJson(route('live.answer', $room->code), $data)->assertOk()->assertJsonMissingPath('feedback')->assertJsonPath('players.0.score', 0);
        $this->withSession(['live_members' => [$room->id => 'partial']])->postJson(route('live.answer', $room->code), array_replace($data, ['answer' => '["A"]']))->assertOk()->assertJsonMissingPath('feedback');
        $this->travel(30)->seconds();
        $this->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('feedback.correct', false)->assertJsonPath('feedback.given_keys', ['A'])->assertJsonPath('players.0.score', 1)->assertJsonPath('players.1.score', 0);
        $this->withSession(['live_members' => [$room->id => 'full']])->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('feedback.correct', true)->assertJsonPath('feedback.given_keys', ['A', 'C']);
        $this->withSession(['live_members' => [$room->id => 'absent']])->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('feedback.correct', false)->assertJsonPath('feedback.given', 'Sin respuesta')->assertJsonPath('feedback.answer', 'Opción A · Opción C');
        $this->postJson(route('live.answer', $room->code), $data)->assertConflict();
    }

    public function test_long_runs_include_multiple_selection_and_short_runs_keep_variety(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $tags = ['who-am-i', 'chronology', 'who-said-it', 'complete-verse', 'matching', 'odd-one-out', 'where-event', 'multi-select', 'lectura-atenta'];
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            foreach (BibleQuiz::LENGTHS as $length) {
                $run = $quiz->create($level, $length);
                $this->assertCount($length, array_unique($run['ids']));
                $selected = BibleQuestion::whereIn('id', $run['ids'])->get();
                if ($length > 5) {
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => $question->qtype === 'multi_select'));
                } else {
                    $formats = $selected->map(fn (BibleQuestion $question): string => collect($question->tags)->first(fn (string $tag): bool => in_array($tag, $tags, true)) ?? $question->qtype)->unique();
                    $this->assertCount(5, $formats);
                }
                if (in_array($level, ['hard', 'ultra'], true)) {
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => in_array('lectura-atenta', $question->tags, true)));
                }
            }
        }
    }
}
