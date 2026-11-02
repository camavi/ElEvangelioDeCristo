<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use App\Models\LiveQuizRoom;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WhoSaidItQuizTest extends TestCase
{
    use RefreshDatabase;

    public function test_speaker_questions_have_clear_attributions_and_grade_every_option(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $questions = BibleQuestion::where('ref', 'like', 'SPEAKER_%')->with(['translations', 'options'])->get();
        $expected = ['SPEAKER_EASY_001' => 'Jesús', 'SPEAKER_EASY_002' => 'Samuel', 'SPEAKER_MEDIUM_001' => 'Simón Pedro', 'SPEAKER_MEDIUM_002' => 'Tomás', 'SPEAKER_HARD_001' => 'Poncio Pilato', 'SPEAKER_HARD_002' => 'Juan el Bautista', 'SPEAKER_ULTRA_001' => 'Gamaliel', 'SPEAKER_ULTRA_002' => 'Agripa'];
        $this->assertCount(8, $questions);
        foreach ($questions as $question) {
            $this->assertSame('mcq', $question->qtype);
            $this->assertCount(4, $question->options);
            $this->assertCount(1, $question->options->where('is_correct', true));
            $this->assertSame($expected[$question->ref], $question->options->firstWhere('is_correct', true)->translations['es']);
            $run = $quiz->challengeRun([$question->id => $question->toArray()], $question->difficulty);
            $state = $quiz->state($run);
            $this->assertSame('who_said_it', $state['question']['format']);
            $this->assertArrayNotHasKey('is_correct', $state['question']['options'][0]);
            foreach ($question->options as $option) {
                $answer = $quiz->answer($run, $question->id, $option->option_key)['answers'][$question->id];
                $this->assertSame($option->is_correct, $answer['correct']);
                $this->assertSame($expected[$question->ref], $answer['answer']);
                $this->assertNotEmpty($answer['message']);
                $this->assertSame($question->verses, $answer['verses']);
            }
        }
        $baptist = $questions->firstWhere('ref', 'SPEAKER_HARD_002');
        $this->assertStringContainsString('evangelista', $baptist->translations->firstWhere('lang', 'es')->message);
        $token = (string) Str::uuid();
        $run = $quiz->challengeRun([$baptist->id => $baptist->toArray()], 'hard');
        $this->withSession(['bible_runs' => [$token => $run]])->getJson(route('quiz.state', $token))->assertOk()->assertJsonPath('question.format', 'who_said_it')->assertJsonPath('feedback', null);
    }

    public function test_mixed_runs_include_a_speaker_without_losing_other_formats(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            $ids = BibleQuestion::where('difficulty', $level)->where('ref', 'like', 'SPEAKER_%')->pluck('id')->all();
            $this->assertCount(2, $ids);
            foreach (BibleQuiz::LENGTHS as $length) {
                $run = $quiz->create($level, $length);
                if ($length > 5 || in_array($level, ['easy', 'medium'], true)) {
                    $this->assertNotEmpty(array_intersect($ids, $run['ids']));
                }
                $this->assertCount($length, array_unique($run['ids']));
                $selected = BibleQuestion::whereIn('id', $run['ids'])->get();
                foreach ($length > 5 || in_array($level, ['easy', 'medium'], true) ? ['who-am-i', 'chronology'] : [] as $format) {
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => in_array($format, $question->tags, true)));
                }
            }
        }
    }

    public function test_live_speaker_question_reveals_attribution_only_after_the_deadline(): void
    {
        $this->freezeTime();
        $this->seed(BibleQuestionSeeder::class);
        $question = BibleQuestion::where('ref', 'SPEAKER_ULTRA_002')->with(['translations', 'options'])->firstOrFail();
        $run = app(BibleQuiz::class)->challengeRun([$question->id => $question->toArray()], 'ultra');
        $room = LiveQuizRoom::factory()->create(['run' => $run, 'starts_at' => now(), 'expires_at' => now()->addSeconds(35), 'players' => ['friend' => ['name' => 'Amigo', 'host' => false, 'answers' => []]]]);
        $this->withSession(['live_members' => [$room->id => 'friend']])->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('question.format', 'who_said_it')->assertJsonMissingPath('feedback');
        $this->postJson(route('live.answer', $room->code), ['index' => 0, 'question_id' => $question->id, 'answer' => $question->options->firstWhere('is_correct', true)->option_key])->assertOk()->assertJsonMissingPath('feedback')->assertJsonPath('players.0.score', 0);
        $this->travel(30)->seconds();
        $this->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('feedback.answer', 'Agripa')->assertJsonPath('feedback.correct', true)->assertJsonPath('players.0.score', 1);
    }
}
