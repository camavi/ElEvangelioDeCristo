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

class OrderingQuizTest extends TestCase
{
    use RefreshDatabase;

    private function question(): BibleQuestion
    {
        $keys = ['r7', 'b2', 'p9', 'k4'];
        $question = BibleQuestion::factory()->create(['qtype' => 'ordering', 'tags' => ['chronology'], 'accepted_answers' => [['answer' => json_encode($keys)]]]);
        BibleQuestionTranslation::factory()->create(['bible_question_id' => $question->id]);
        foreach ($keys as $index => $key) {
            BibleQuestionOption::factory()->create(['bible_question_id' => $question->id, 'option_key' => $key, 'is_correct' => false, 'sort_order' => $index + 1, 'translations' => ['es' => 'Paso '.($index + 1)]]);
        }

        return $question->load(['translations', 'options']);
    }

    public function test_catalog_sequences_are_distinct_shuffled_and_graded_as_a_whole(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $questions = BibleQuestion::where('qtype', 'ordering')->with(['translations', 'options'])->get();
        $this->assertCount(42, $questions);
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            $this->assertCount(in_array($level, ['easy', 'medium'], true) ? 11 : 10, $questions->where('difficulty', $level));
            foreach (BibleQuiz::LENGTHS as $length) {
                $run = $quiz->create($level, $length);
                if ($length > 5) {
                    $this->assertNotEmpty(array_intersect($run['ids'], $questions->pluck('id')->all()));
                }
                $this->assertCount($length, array_unique($run['ids']));
            }
        }
        foreach ($questions as $question) {
            $expected = json_decode($question->accepted_answers[0]['answer'], true);
            $run = $quiz->challengeRun([$question->id => $question->toArray()], $question->difficulty);
            $run['option_orders'][$question->id] = $expected;
            $public = $quiz->state($run)['question'];
            $this->assertSame('ordering', $public['type']);
            $this->assertNotSame($expected, array_column($public['options'], 'key'));
            $this->assertArrayNotHasKey('accepted_answers', $public);
            $this->assertArrayNotHasKey('sort_order', $public['options'][0]);
            $right = $quiz->answer($run, $question->id, json_encode($expected))['answers'][$question->id];
            $this->assertTrue($right['correct']);
            $this->assertSame($expected, $right['given_order']);
            $wrong = $quiz->answer($run, $question->id, json_encode(array_reverse($expected)))['answers'][$question->id];
            $this->assertFalse($wrong['correct']);
            $this->assertStringContainsString(' → ', $right['answer']);
            $this->assertSame($question->verses, $right['verses']);
        }
    }

    public function test_incomplete_duplicate_unknown_nested_and_non_json_answers_are_rejected(): void
    {
        $question = $this->question();
        $quiz = app(BibleQuiz::class);
        $run = $quiz->challengeRun([$question->id => $question->toArray()], 'easy');
        foreach (['r7', 'null', '{}', '["r7","b2"]', '["r7","r7","p9","k4"]', '["r7","b2","p9","foreign"]', '["r7","b2","p9",["k4"]]'] as $answer) {
            try {
                $quiz->answer($run, $question->id, $answer);
                $this->fail('Malformed ordering answer was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('answer', $exception->errors());
            }
        }
    }

    public function test_quiz_api_preserves_ordering_feedback_and_does_not_allow_replacing_a_submission(): void
    {
        foreach (range(1, 5) as $number) {
            $this->question();
        }
        $state = $this->postJson(route('quiz.start'), ['difficulty' => 'easy', 'length' => 5])->assertOk()->assertJsonPath('question.type', 'ordering')->json();
        $base = '/preguntas-biblicas/partidas/'.$state['token'];
        $id = $state['question']['id'];
        $data = ['question_id' => $id, 'answer' => '["r7","b2","p9","k4"]'];
        $this->postJson($base.'/respuesta', $data)->assertOk()->assertJsonPath('feedback.correct', true)->assertJsonPath('feedback.given_order', ['r7', 'b2', 'p9', 'k4']);
        $this->postJson($base.'/respuesta', array_replace($data, ['answer' => '["k4","p9","b2","r7"]']))->assertOk()->assertJsonPath('feedback.correct', true);
        $this->postJson($base.'/siguiente', ['question_id' => $id])->assertOk()->assertJsonPath('score', 1);
    }

    public function test_live_ordering_keeps_solutions_private_until_review_and_rejects_late_answers(): void
    {
        $this->freezeTime();
        $question = $this->question();
        $run = app(BibleQuiz::class)->challengeRun([$question->id => $question->toArray()], 'easy');
        $room = LiveQuizRoom::factory()->create(['run' => $run, 'starts_at' => now(), 'expires_at' => now()->addSeconds(35), 'players' => ['guest' => ['name' => 'Amigo', 'host' => false, 'answers' => []]]]);
        $this->withSession(['live_members' => [$room->id => 'guest']]);
        $this->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('question.type', 'ordering')->assertJsonMissingPath('feedback');
        $data = ['index' => 0, 'question_id' => $question->id, 'answer' => '["r7","b2","p9","k4"]'];
        $this->postJson(route('live.answer', $room->code), $data)->assertOk()->assertJsonPath('answered', true)->assertJsonMissingPath('feedback')->assertJsonPath('players.0.score', 0);
        $this->travel(30)->seconds();
        $this->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('feedback.correct', true)->assertJsonPath('players.0.score', 1)->assertJsonPath('feedback.answer', 'Paso 1 → Paso 2 → Paso 3 → Paso 4');
        $this->postJson(route('live.answer', $room->code), $data)->assertConflict();
    }
}
