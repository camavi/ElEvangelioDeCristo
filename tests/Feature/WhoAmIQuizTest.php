<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use App\Models\LiveQuizRoom;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhoAmIQuizTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_level_has_two_characters_with_three_clues_and_one_correct_choice(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $questions = BibleQuestion::where('ref', 'like', 'WHOAMI_%')->with(['translations', 'options'])->get();
        $this->assertCount(8, $questions);
        foreach (BibleQuiz::LEVELS as $level => $label) {
            $this->assertCount(2, $questions->where('difficulty', $level));
        }
        foreach ($questions as $question) {
            $this->assertSame('mcq', $question->qtype);
            $this->assertCount(4, $question->options);
            $this->assertCount(1, $question->options->where('is_correct', true));
            $run = $quiz->challengeRun([$question->id => $question->toArray()], $question->difficulty);
            $state = $quiz->state($run);
            $this->assertSame('who_am_i', $state['question']['format']);
            $this->assertCount(2, $state['question']['clues']);
            $this->assertStringStartsWith('¿Quién soy?', $state['question']['prompt']);
            foreach ($question->options as $option) {
                $answer = $quiz->answer($run, $question->id, $option->option_key)['answers'][$question->id];
                $this->assertSame($option->is_correct, $answer['correct']);
            }
        }
    }

    public function test_new_runs_include_a_character_and_keep_hard_level_detail_questions(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            foreach (BibleQuiz::LENGTHS as $length) {
                $run = $quiz->create($level, $length);
                $this->assertCount($length, array_unique($run['ids']));
                $selected = BibleQuestion::whereIn('id', $run['ids'])->get();
                if ($length > 5 || in_array($level, ['easy', 'medium'], true)) {
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => in_array('who-am-i', $question->tags, true)));
                }
                if (in_array($level, ['hard', 'ultra'], true)) {
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => in_array('lectura-atenta', $question->tags, true)));
                }
            }
        }
    }

    public function test_live_clues_are_released_at_shared_times_and_future_clues_are_not_sent(): void
    {
        $this->freezeTime();
        $room = LiveQuizRoom::factory()->create(['starts_at' => now(), 'expires_at' => now()->addSeconds(175)]);
        $run = $room->run;
        $id = $run['ids'][0];
        $run['snapshot'][$id]['qtype'] = 'mcq';
        $run['snapshot'][$id]['tags'] = ['who-am-i'];
        $run['snapshot'][$id]['translations'][0]['prompt'] = '¿Quién soy? Primera pista.';
        $run['snapshot'][$id]['translations'][0]['hint'] = "Segunda pista.\nTercera pista.";
        $run['snapshot'][$id]['options'] = collect(['A', 'B', 'C', 'D'])->map(fn (string $key): array => ['option_key' => $key, 'is_correct' => $key === 'A', 'translations' => ['es' => 'Personaje '.$key]])->all();
        $run['option_orders'][$id] = ['A', 'B', 'C', 'D'];
        $room->update(['run' => $run, 'players' => ['one' => ['name' => 'Uno', 'host' => false, 'answers' => []], 'two' => ['name' => 'Dos', 'host' => false, 'answers' => []]]]);
        $url = route('live.state', $room->code);
        $this->withSession(['live_members' => [$room->id => 'one']])->getJson($url)->assertOk()->assertJsonPath('question.clues', [])->assertJsonPath('question.hint', null)->assertDontSee('Segunda pista')->assertDontSee('Tercera pista');
        $this->travel(10)->seconds();
        $one = $this->getJson($url)->assertOk()->assertJsonPath('question.clues', ['Segunda pista.'])->assertDontSee('Tercera pista')->json('question');
        $this->withSession(['live_members' => [$room->id => 'two']])->getJson($url)->assertOk()->assertJsonPath('question', $one);
        $this->travel(10)->seconds();
        $this->getJson($url)->assertOk()->assertJsonPath('question.clues', ['Segunda pista.', 'Tercera pista.'])->assertJsonMissingPath('feedback');
        $this->travel(10)->seconds();
        $this->getJson($url)->assertOk()->assertJsonPath('status', 'review')->assertJsonPath('question.clues', ['Segunda pista.', 'Tercera pista.']);
    }
}
