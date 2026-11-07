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

class MatchingQuizTest extends TestCase
{
    use RefreshDatabase;

    private function question(): BibleQuestion
    {
        $pairs = ['left1' => 'right3', 'left2' => 'right1', 'left3' => 'right4', 'left4' => 'right2'];
        $question = BibleQuestion::factory()->create(['qtype' => 'matching', 'tags' => ['matching'], 'accepted_answers' => [['answer' => json_encode($pairs)]]]);
        BibleQuestionTranslation::factory()->create(['bible_question_id' => $question->id]);
        foreach (array_merge(array_keys($pairs), array_values($pairs)) as $index => $key) {
            BibleQuestionOption::factory()->create(['bible_question_id' => $question->id, 'option_key' => $key, 'is_correct' => false, 'sort_order' => $index + 1, 'translations' => ['es' => $key]]);
        }

        return $question->load(['translations', 'options']);
    }

    public function test_catalog_pairing_questions_and_grades_without_exposing_the_mapping(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $questions = BibleQuestion::where('qtype', 'matching')->with(['translations', 'options'])->get();
        $this->assertCount(342, $questions);
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            $this->assertCount(['easy' => 56, 'medium' => 66, 'hard' => 110, 'ultra' => 110][$level], $questions->where('difficulty', $level));
        }
        foreach ($questions as $question) {
            $expected = json_decode($question->accepted_answers[0]['answer'], true);
            $run = $quiz->challengeRun([$question->id => $question->toArray()], $question->difficulty);
            $public = $quiz->state($run)['question'];
            $this->assertSame('matching', $public['format']);
            $this->assertCount(4, $public['matching']['left']);
            $this->assertCount(4, $public['matching']['right']);
            $this->assertArrayNotHasKey('accepted_answers', $public);
            $this->assertArrayNotHasKey('is_correct', $public['matching']['right'][0]);
            $right = $quiz->answer($run, $question->id, json_encode(array_reverse($expected, true)))['answers'][$question->id];
            $this->assertTrue($right['correct']);
            $this->assertStringContainsString(' ↔ ', $right['answer']);
            $wrong = array_combine(array_keys($expected), array_merge(array_slice(array_values($expected), 1), [array_values($expected)[0]]));
            $this->assertFalse($quiz->answer($run, $question->id, json_encode($wrong))['answers'][$question->id]['correct']);
        }
    }

    public function test_missing_duplicate_unknown_or_nested_pairings_are_rejected(): void
    {
        $question = $this->question();
        $quiz = app(BibleQuiz::class);
        $run = $quiz->challengeRun([$question->id => $question->toArray()], 'easy');
        $expected = json_decode($question->accepted_answers[0]['answer'], true);
        $duplicate = array_replace($expected, ['left2' => 'right3']);
        $unknown = array_replace($expected, ['left2' => 'unknown']);
        $nested = array_replace($expected, ['left2' => ['right1']]);
        $extra = $expected + ['extra' => 'right1'];
        $foreignLeft = $expected;
        unset($foreignLeft['left1']);
        $foreignLeft['unknown'] = 'right3';
        foreach (['not-json', 'null', '[]', '{}', json_encode(array_values($expected)), json_encode(array_slice($expected, 0, 3)), json_encode($duplicate), json_encode($unknown), json_encode($nested), json_encode($extra), json_encode($foreignLeft)] as $answer) {
            try {
                $quiz->answer($run, $question->id, $answer);
                $this->fail('Malformed matching answer was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('answer', $exception->errors());
            }
        }
    }

    public function test_quiz_api_stores_the_submitted_pairs_and_prevents_replacement(): void
    {
        foreach (range(1, 5) as $number) {
            $this->question();
        }
        $state = $this->postJson(route('quiz.start'), ['difficulty' => 'easy', 'length' => 5])->assertOk()->assertJsonPath('question.type', 'matching')->json();
        $id = $state['question']['id'];
        $base = '/preguntas-biblicas/partidas/'.$state['token'];
        $expected = ['left1' => 'right3', 'left2' => 'right1', 'left3' => 'right4', 'left4' => 'right2'];
        $this->postJson($base.'/respuesta', ['question_id' => $id, 'answer' => '{}'])->assertUnprocessable();
        $this->postJson($base.'/respuesta', ['question_id' => $id, 'answer' => json_encode($expected)])->assertOk()->assertJsonPath('feedback.correct', true)->assertJsonPath('feedback.given_pairs', $expected);
        $this->postJson($base.'/respuesta', ['question_id' => $id, 'answer' => '{}'])->assertOk()->assertJsonPath('feedback.correct', true);
        $this->getJson($base)->assertOk()->assertJsonPath('feedback.given_pairs', $expected);
        $this->postJson($base.'/siguiente', ['question_id' => $id])->assertOk()->assertJsonPath('score', 1);
    }

    public function test_live_pairs_are_private_until_review_and_no_partial_points_are_awarded(): void
    {
        $this->freezeTime();
        $question = $this->question();
        $run = app(BibleQuiz::class)->challengeRun([$question->id => $question->toArray()], 'easy');
        $room = LiveQuizRoom::factory()->create(['run' => $run, 'starts_at' => now(), 'expires_at' => now()->addSeconds(35), 'players' => ['guest' => ['name' => 'Amigo', 'host' => false, 'answers' => []], 'other' => ['name' => 'Otro', 'host' => false, 'answers' => []]]]);
        $this->withSession(['live_members' => [$room->id => 'guest']]);
        $this->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('question.format', 'matching')->assertJsonMissingPath('feedback');
        $expected = json_decode($question->accepted_answers[0]['answer'], true);
        $data = ['index' => 0, 'question_id' => $question->id, 'answer' => json_encode($expected)];
        $this->postJson(route('live.answer', $room->code), $data)->assertOk()->assertJsonPath('answered', true)->assertJsonMissingPath('feedback')->assertJsonPath('players.0.score', 0);
        $wrong = $expected;
        [$wrong['left1'], $wrong['left2']] = [$wrong['left2'], $wrong['left1']];
        $this->withSession(['live_members' => [$room->id => 'other']])->postJson(route('live.answer', $room->code), array_replace($data, ['answer' => json_encode($wrong)]))->assertOk()->assertJsonPath('status', 'review')->assertJsonPath('feedback.correct', false);
        $this->travel(4)->seconds();
        $this->getJson(route('live.state', $room->code))->assertOk()->assertJsonPath('feedback.correct', false)->assertJsonPath('players.0.score', 1)->assertJsonPath('players.1.score', 0);
        $this->postJson(route('live.answer', $room->code), $data)->assertConflict();
    }

    public function test_short_hard_runs_rotate_optional_formats_and_long_runs_include_all(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $formats = ['who-am-i', 'chronology', 'who-said-it', 'complete-verse', 'matching', 'odd-one-out', 'where-event', 'multi-select'];
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            foreach (BibleQuiz::LENGTHS as $length) {
                $run = $quiz->create($level, $length);
                $this->assertCount($length, array_unique($run['ids']));
                $selected = BibleQuestion::whereIn('id', $run['ids'])->get();
                $present = $selected->flatMap(fn (BibleQuestion $question): array => array_values(array_intersect($question->tags, $formats)))->unique();
                $hard = in_array($level, ['hard', 'ultra'], true);
                if ($length === 5) {
                    $this->assertGreaterThanOrEqual($hard ? 3 : 4, $present->count());
                    $this->assertLessThanOrEqual($hard ? 4 : 5, $present->count());
                } else {
                    $this->assertCount(8, $present);
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => $question->qtype === 'true_false'));
                }
                if ($hard) {
                    $this->assertTrue($selected->contains(fn (BibleQuestion $question): bool => in_array('lectura-atenta', $question->tags, true)));
                }
            }
        }
    }
}
