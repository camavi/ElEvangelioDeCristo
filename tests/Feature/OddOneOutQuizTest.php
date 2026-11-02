<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use App\Models\LiveQuizRoom;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OddOneOutQuizTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_group_has_one_intruder_and_an_explicit_passage_criterion(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $questions = BibleQuestion::where('ref', 'like', 'ODD_%')->with(['translations', 'options'])->get();
        $expected = ['ODD_EASY_001' => 'Plata', 'ODD_EASY_002' => 'Lot', 'ODD_MEDIUM_001' => 'Andrés', 'ODD_MEDIUM_002' => 'Isaac', 'ODD_HARD_001' => 'Sara', 'ODD_HARD_002' => 'Bernabé', 'ODD_ULTRA_001' => 'Cus', 'ODD_ULTRA_002' => 'Silas'];
        $this->assertCount(8, $questions);
        $quiz = app(BibleQuiz::class);
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            $this->assertCount(2, $questions->where('difficulty', $level));
        }
        foreach ($questions as $question) {
            $translation = $question->translations->firstWhere('lang', 'es');
            $this->assertStringContainsString(' NO ', $translation->prompt);
            $this->assertNotEmpty($question->verses);
            $this->assertCount(4, $question->options);
            $this->assertCount(1, $question->options->where('is_correct', true));
            $this->assertSame($expected[$question->ref], $question->options->firstWhere('is_correct', true)->translations['es']);
            $run = $quiz->challengeRun([$question->id => $question->toArray()], $question->difficulty);
            $state = $quiz->state($run);
            $this->assertSame('odd_one_out', $state['question']['format']);
            $this->assertArrayNotHasKey('message', $state['question']);
            foreach ($question->options as $option) {
                $answer = $quiz->answer($run, $question->id, $option->option_key)['answers'][$question->id];
                $this->assertSame($option->is_correct, $answer['correct']);
                $this->assertSame($expected[$question->ref], $answer['answer']);
                $this->assertStringContainsString(mb_strtolower($expected[$question->ref]), mb_strtolower($answer['message']));
            }
        }
    }

    public function test_short_runs_rotate_distinct_formats_and_long_runs_preserve_true_false(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $tags = ['who-am-i', 'chronology', 'who-said-it', 'complete-verse', 'matching', 'odd-one-out', 'where-event', 'multi-select', 'lectura-atenta'];
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            foreach (BibleQuiz::LENGTHS as $length) {
                $run = $quiz->create($level, $length);
                $selected = BibleQuestion::whereIn('id', $run['ids'])->get();
                $this->assertCount($length, array_unique($run['ids']));
                $present = $selected->map(fn (BibleQuestion $question): string => collect($question->tags)->first(fn (string $tag): bool => in_array($tag, $tags, true)) ?? $question->qtype)->unique();
                if ($length === 5) {
                    $this->assertCount(5, $present);
                } else {
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => in_array('odd-one-out', $question->tags, true)));
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => $question->qtype === 'true_false'));
                }
                if (in_array($level, ['hard', 'ultra'], true)) {
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => in_array('lectura-atenta', $question->tags, true)));
                }
            }
        }
    }

    public function test_live_intruder_choice_is_scored_on_the_server_and_revealed_after_time(): void
    {
        $this->freezeTime();
        $this->seed(BibleQuestionSeeder::class);
        $question = BibleQuestion::where('ref', 'ODD_MEDIUM_001')->with(['translations', 'options'])->firstOrFail();
        $run = app(BibleQuiz::class)->challengeRun([$question->id => $question->toArray()], 'medium');
        $room = LiveQuizRoom::factory()->create(['run' => $run, 'starts_at' => now(), 'expires_at' => now()->addSeconds(35), 'players' => ['guest' => ['name' => 'Amigo', 'host' => false, 'answers' => []]]]);
        $this->withSession(['live_members' => [$room->id => 'guest']])->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('question.format', 'odd_one_out')->assertJsonMissingPath('feedback');
        $this->postJson(route('live.answer', $room->code), ['index' => 0, 'question_id' => $question->id, 'answer' => $question->options->firstWhere('is_correct', true)->option_key, 'score' => 100])->assertOk()->assertJsonMissingPath('feedback')->assertJsonPath('players.0.score', 0);
        $this->travel(30)->seconds();
        $this->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('feedback.correct', true)->assertJsonPath('feedback.answer', 'Andrés')->assertJsonPath('players.0.score', 1);
    }
}
