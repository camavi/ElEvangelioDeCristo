<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use App\Models\LiveQuizRoom;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CompleteVerseQuizTest extends TestCase
{
    use RefreshDatabase;

    public function test_verses_show_the_edition_and_one_blank_with_one_correct_word(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $questions = BibleQuestion::where('ref', 'like', 'VERSE_%')->with(['translations', 'options'])->get();
        $expected = ['VERSE_EASY_001' => 'mundo', 'VERSE_EASY_002' => 'tierra', 'VERSE_MEDIUM_001' => 'luz', 'VERSE_MEDIUM_002' => 'vid', 'VERSE_HARD_001' => 'engaño', 'VERSE_HARD_002' => 'apagará', 'VERSE_ULTRA_001' => 'cetro', 'VERSE_ULTRA_002' => 'conciencia'];
        $this->assertCount(8, $questions);
        foreach ($questions as $question) {
            $run = $quiz->challengeRun([$question->id => $question->toArray()], $question->difficulty);
            $state = $quiz->state($run);
            $this->assertSame('complete_verse', $state['question']['format']);
            $this->assertSame(1, substr_count($state['question']['prompt'], '____'));
            $this->assertStringContainsString('Reina-Valera 1909', $state['question']['prompt']);
            $this->assertStringContainsString($question->verses, $state['question']['prompt']);
            $this->assertCount(4, $state['question']['options']);
            $this->assertCount(1, $question->options->where('is_correct', true));
            $this->assertArrayNotHasKey('message', $state['question']);
            foreach ($question->options as $option) {
                $answer = $quiz->answer($run, $question->id, $option->option_key)['answers'][$question->id];
                $this->assertSame($option->is_correct, $answer['correct']);
                $this->assertSame($expected[$question->ref], $answer['answer']);
                $this->assertStringContainsString($expected[$question->ref], $answer['message']);
                $this->assertStringNotContainsString('____', $answer['message']);
            }
        }
        $token = (string) Str::uuid();
        $question = $questions->firstWhere('ref', 'VERSE_MEDIUM_001');
        $run = $quiz->challengeRun([$question->id => $question->toArray()], 'medium');
        $this->withSession(['bible_runs' => [$token => $run]])->getJson(route('quiz.state', $token))->assertOk()->assertJsonPath('question.format', 'complete_verse')->assertJsonPath('feedback', null);
        $this->postJson(route('quiz.answer', $token), ['question_id' => $question->id, 'answer' => $question->options->firstWhere('is_correct', true)->option_key])->assertOk()->assertJsonPath('feedback.correct', true)->assertJsonPath('feedback.answer', 'luz');
    }

    public function test_mixed_runs_include_verse_completion_with_the_previous_formats(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            $ids = BibleQuestion::where('difficulty', $level)->where('ref', 'like', 'VERSE_%')->pluck('id')->all();
            $this->assertCount(2, $ids);
            foreach (BibleQuiz::LENGTHS as $length) {
                $run = $quiz->create($level, $length);
                if ($length > 5 || in_array($level, ['easy', 'medium'], true)) {
                    $this->assertNotEmpty(array_intersect($ids, $run['ids']));
                }
                $this->assertCount($length, array_unique($run['ids']));
                $selected = BibleQuestion::whereIn('id', $run['ids'])->get();
                foreach ($length > 5 || in_array($level, ['easy', 'medium'], true) ? ['who-am-i', 'chronology', 'who-said-it'] : [] as $format) {
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => in_array($format, $question->tags, true)));
                }
            }
        }
    }

    public function test_live_completion_reveals_the_missing_word_only_during_review(): void
    {
        $this->freezeTime();
        $this->seed(BibleQuestionSeeder::class);
        $question = BibleQuestion::where('ref', 'VERSE_ULTRA_002')->with(['translations', 'options'])->firstOrFail();
        $run = app(BibleQuiz::class)->challengeRun([$question->id => $question->toArray()], 'ultra');
        $room = LiveQuizRoom::factory()->create(['run' => $run, 'starts_at' => now(), 'expires_at' => now()->addSeconds(35), 'players' => ['guest' => ['name' => 'Amigo', 'host' => false, 'answers' => []]]]);
        $this->withSession(['live_members' => [$room->id => 'guest']])->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('question.format', 'complete_verse')->assertJsonMissingPath('feedback');
        $this->postJson(route('live.answer', $room->code), ['index' => 0, 'question_id' => $question->id, 'answer' => $question->options->firstWhere('is_correct', true)->option_key])->assertOk()->assertJsonMissingPath('feedback')->assertJsonPath('players.0.score', 0);
        $this->travel(30)->seconds();
        $this->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('feedback.answer', 'conciencia')->assertJsonPath('feedback.correct', true)->assertJsonPath('players.0.score', 1);
    }
}
