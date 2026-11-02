<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use App\Models\LiveQuizRoom;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WhereEventQuizTest extends TestCase
{
    use RefreshDatabase;

    public function test_place_questions_have_one_correct_location_and_explain_the_episode(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $questions = BibleQuestion::where('ref', 'like', 'WHERE_%')->with(['translations', 'options'])->get();
        $expected = ['WHERE_EASY_001' => 'Caná', 'WHERE_EASY_002' => 'Gólgota', 'WHERE_MEDIUM_001' => 'Sicar', 'WHERE_MEDIUM_002' => 'Filipos', 'WHERE_HARD_001' => 'Corinto', 'WHERE_HARD_002' => 'Betesda', 'WHERE_ULTRA_001' => 'Besor', 'WHERE_ULTRA_002' => 'El vado de Jaboc'];
        $this->assertCount(8, $questions);
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            $this->assertCount(2, $questions->where('difficulty', $level));
        }
        foreach ($questions as $question) {
            $this->assertCount(4, $question->options);
            $this->assertCount(1, $question->options->where('is_correct', true));
            $this->assertSame($expected[$question->ref], $question->options->firstWhere('is_correct', true)->translations['es']);
            $run = $quiz->challengeRun([$question->id => $question->toArray()], $question->difficulty);
            $public = $quiz->state($run)['question'];
            $this->assertSame('where_event', $public['format']);
            $this->assertArrayNotHasKey('is_correct', $public['options'][0]);
            $this->assertArrayNotHasKey('message', $public);
            foreach ($question->options as $option) {
                $answer = $quiz->answer($run, $question->id, $option->option_key)['answers'][$question->id];
                $this->assertSame($option->is_correct, $answer['correct']);
                $this->assertSame($expected[$question->ref], $answer['answer']);
                $this->assertSame($question->verses, $answer['verses']);
                $this->assertStringContainsString(mb_strtolower($expected[$question->ref]), mb_strtolower($answer['message']));
            }
        }
        $question = $questions->firstWhere('ref', 'WHERE_MEDIUM_002');
        $token = (string) Str::uuid();
        $run = $quiz->challengeRun([$question->id => $question->toArray()], 'medium');
        $this->withSession(['bible_runs' => [$token => $run]])->getJson(route('quiz.state', $token))->assertOk()->assertJsonPath('question.format', 'where_event')->assertJsonPath('feedback', null);
        $this->postJson(route('quiz.answer', $token), ['question_id' => $question->id, 'answer' => $question->options->firstWhere('is_correct', true)->option_key])->assertOk()->assertJsonPath('feedback.answer', 'Filipos')->assertJsonPath('feedback.correct', true);
    }

    public function test_place_questions_enter_long_runs_while_short_runs_keep_five_distinct_formats(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $tags = ['who-am-i', 'chronology', 'who-said-it', 'complete-verse', 'matching', 'odd-one-out', 'where-event', 'multi-select', 'lectura-atenta'];
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            foreach (BibleQuiz::LENGTHS as $length) {
                $run = $quiz->create($level, $length);
                $selected = BibleQuestion::whereIn('id', $run['ids'])->get();
                $this->assertCount($length, array_unique($run['ids']));
                if ($length === 5) {
                    $present = $selected->map(fn (BibleQuestion $question): string => collect($question->tags)->first(fn (string $tag): bool => in_array($tag, $tags, true)) ?? $question->qtype)->unique();
                    $this->assertCount(5, $present);
                } else {
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => in_array('where-event', $question->tags, true)));
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => $question->qtype === 'true_false'));
                }
                if (in_array($level, ['hard', 'ultra'], true)) {
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => in_array('lectura-atenta', $question->tags, true)));
                }
            }
        }
    }

    public function test_live_place_answer_is_not_revealed_until_the_question_closes(): void
    {
        $this->freezeTime();
        $this->seed(BibleQuestionSeeder::class);
        $question = BibleQuestion::where('ref', 'WHERE_HARD_002')->with(['translations', 'options'])->firstOrFail();
        $run = app(BibleQuiz::class)->challengeRun([$question->id => $question->toArray()], 'hard');
        $room = LiveQuizRoom::factory()->create(['run' => $run, 'starts_at' => now(), 'expires_at' => now()->addSeconds(35), 'players' => ['guest' => ['name' => 'Amigo', 'host' => false, 'answers' => []]]]);
        $this->withSession(['live_members' => [$room->id => 'guest']])->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('question.format', 'where_event')->assertJsonMissingPath('feedback');
        $this->postJson(route('live.answer', $room->code), ['index' => 0, 'question_id' => $question->id, 'answer' => $question->options->firstWhere('is_correct', true)->option_key])->assertOk()->assertJsonMissingPath('feedback')->assertJsonPath('players.0.score', 0);
        $this->travel(30)->seconds();
        $this->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('feedback.answer', 'Betesda')->assertJsonPath('feedback.correct', true)->assertJsonPath('players.0.score', 1);
    }
}
