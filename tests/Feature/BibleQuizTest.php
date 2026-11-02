<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use App\Models\BibleQuestionOption;
use App\Models\BibleQuestionTranslation;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BibleQuizTest extends TestCase
{
    use RefreshDatabase;

    private function question(array $attributes = [], string $prompt = ''): BibleQuestion
    {
        $question = BibleQuestion::factory()->create($attributes);
        BibleQuestionTranslation::factory()->create(['bible_question_id' => $question->id, 'prompt' => $prompt ?: 'Pregunta única '.$question->ref]);

        return $question;
    }

    public function test_catalog_import_is_repeatable_and_enables_forty_reviewed_questions_per_level(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $this->assertDatabaseCount('bible_questions', 2188);
        $this->assertDatabaseCount('bible_question_translations', 4588);
        $this->assertSame(0, BibleQuestion::where('review_status', 'pending')->count());
        $this->assertSame(136, BibleQuestion::where('ref', 'like', 'DRAFT_%')->where('review_status', 'approved')->where('is_active', true)->count());
        $this->seed(BibleQuestionSeeder::class);
        $this->assertDatabaseCount('bible_questions', 2188);
        $this->assertDatabaseCount('bible_question_translations', 4588);
        $quiz = app(BibleQuiz::class);
        $this->assertSame(['easy' => 204, 'medium' => 204, 'hard' => 302, 'ultra' => 302], $quiz->availability());
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            $run = $quiz->create($level, 40);
            $this->assertCount(40, array_unique($run['ids']));
            $this->assertSame(40, BibleQuestion::whereIn('id', $run['ids'])->where('review_status', 'approved')->where('is_active', true)->count());
        }
        $this->app->detectEnvironment(fn (): string => 'local');
        $this->assertSame(['easy' => 204, 'medium' => 204, 'hard' => 302, 'ultra' => 302], $quiz->availability());
    }

    public function test_editorial_answers_accept_valid_alternatives_and_reject_incorrect_ones(): void
    {
        $items = collect(json_decode(file_get_contents(resource_path('data/bible-questions-draft.json')), true, flags: JSON_THROW_ON_ERROR))->keyBy('ref');
        foreach ([['DRAFT_EASY_009', '12', '13'], ['DRAFT_MEDIUM_017', '5 panes', '7 panes'], ['DRAFT_HARD_023', 'Melita', 'Creta'], ['DRAFT_ULTRA_005', 'Jefuné', 'Nun']] as [$ref, $correct, $wrong]) {
            $item = $items[$ref];
            $question = $this->question(['accepted_answers' => $item['bible_free_answers']]);
            $run = ['ids' => [$question->id], 'cursor' => 0, 'answers' => []];
            $quiz = app(BibleQuiz::class);
            $this->assertTrue($quiz->answer($run, $question->id, $correct)['answers'][$question->id]['correct']);
            $this->assertFalse($quiz->answer($run, $question->id, $wrong)['answers'][$question->id]['correct']);
        }
    }

    public function test_reviewed_data_has_sources_explanations_and_balanced_true_false_answers(): void
    {
        $items = collect(json_decode(file_get_contents(resource_path('data/bible-questions-draft.json')), true, flags: JSON_THROW_ON_ERROR));
        foreach ($items as $item) {
            $this->assertSame('approved', $item['review_status']);
            $this->assertSame(1, $item['bible_questions']['is_active']);
            $this->assertSame('Reina-Valera 1909', $item['editorial_review']['edition']);
            $this->assertStringStartsWith('https://github.com/BibleAquifer/ReinaValera1909/blob/', $item['editorial_review']['source_url']);
            $this->assertNotEmpty($item['bible_question_translations'][0]['message']);
        }
        foreach (array_keys(BibleQuiz::LEVELS) as $level) {
            $questions = $items->filter(fn (array $item): bool => $item['bible_questions']['difficulty'] === $level && $item['bible_questions']['qtype'] === 'true_false');
            $this->assertCount(10, $questions);
            $this->assertSame(5, $questions->sum(fn (array $item): int => $item['bible_true_false_answers']['is_true']));
        }
    }

    public function test_all_requested_lengths_are_supported_and_questions_do_not_repeat(): void
    {
        foreach (range(1, 40) as $index) {
            $this->question([], 'Pregunta '.$index);
        }
        foreach ([5, 10, 20, 40] as $length) {
            $response = $this->postJson('/preguntas-biblicas/partidas', ['difficulty' => 'easy', 'length' => $length])->assertOk()->assertJsonPath('total', $length)->assertJsonPath('finished', false);
            $token = $response->json('token');
            $run = session('bible_runs.'.$token);
            $this->assertCount($length, array_unique($run['ids']));
            $response->assertJsonMissingPath('question.accepted_answers')->assertJsonMissingPath('question.is_true')->assertJsonMissingPath('question.answer_text');
        }
    }

    public function test_the_server_grades_every_type_and_returns_a_complete_result(): void
    {
        $this->question(['accepted_answers' => [['answer' => 'el señor', 'is_primary' => 1]]]);
        $this->question(['qtype' => 'true_false', 'is_true' => false]);
        $choice = $this->question(['qtype' => 'mcq']);
        BibleQuestionOption::factory()->create(['bible_question_id' => $choice->id]);
        BibleQuestionOption::factory()->create(['bible_question_id' => $choice->id, 'option_key' => 'B', 'is_correct' => false, 'sort_order' => 2, 'translations' => ['es' => 'David']]);
        $this->question();
        $this->question();
        $state = $this->postJson('/preguntas-biblicas/partidas', ['difficulty' => 'easy', 'length' => 5])->assertOk()->json();
        $token = $state['token'];
        $base = '/preguntas-biblicas/partidas/'.$token;
        foreach (range(1, 5) as $step) {
            $question = BibleQuestion::findOrFail($state['question']['id']);
            $answer = match ($question->qtype) {
                'mcq' => 'A', 'true_false' => 'false',
                default => $question->accepted_answers[0]['answer'] === 'el señor' ? '  ¡EL SEÑOR!  ' : 'Dios',
            };
            $payload = ['question_id' => $question->id, 'answer' => $answer];
            $this->postJson($base.'/siguiente', ['question_id' => $question->id])->assertUnprocessable();
            $this->postJson($base.'/respuesta', $payload)->assertOk()->assertJsonPath('feedback.correct', true)->assertJsonPath('score', $step);
            $this->postJson($base.'/respuesta', $payload)->assertOk()->assertJsonPath('score', $step);
            $state = $this->postJson($base.'/siguiente', ['question_id' => $question->id])->assertOk()->json();
            $this->postJson($base.'/siguiente', ['question_id' => $question->id])->assertOk()->assertJsonPath('index', $state['index'] ?? null);
        }
        $this->assertTrue($state['finished']);
        $this->assertSame(5, $state['score']);
        $this->assertCount(5, $state['review']);
        $this->getJson($base)->assertOk()->assertJsonPath('finished', true)->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_wrong_answers_cannot_be_changed_to_inflate_the_score(): void
    {
        foreach (range(1, 5) as $index) {
            $this->question();
        }
        $state = $this->postJson('/preguntas-biblicas/partidas', ['difficulty' => 'easy', 'length' => 5])->json();
        $url = '/preguntas-biblicas/partidas/'.$state['token'].'/respuesta';
        $this->postJson($url, ['question_id' => 999999, 'answer' => 'dios'])->assertUnprocessable();
        $this->postJson($url, ['question_id' => $state['question']['id'], 'answer' => 'Respuesta incorrecta'])->assertOk()->assertJsonPath('score', 0)->assertJsonPath('feedback.correct', false);
        $this->postJson($url, ['question_id' => $state['question']['id'], 'answer' => 'dios'])->assertOk()->assertJsonPath('score', 0);
    }

    public function test_invalid_settings_expired_sessions_and_duplicate_prompts_are_rejected(): void
    {
        $this->question([], '¿Quién creó el mundo?');
        $this->question([], '¿Quién creó el mundo?');
        $this->postJson('/preguntas-biblicas/partidas', ['difficulty' => 'easy', 'length' => 5])->assertUnprocessable();
        $this->postJson('/preguntas-biblicas/partidas', ['difficulty' => 'hacked', 'length' => 500])->assertUnprocessable();
        $this->get('/question')->assertStatus(301)->assertRedirect('/preguntas-biblicas');
        $this->getJson('/preguntas-biblicas/partidas/00000000-0000-4000-8000-000000000000')->assertGone();
        foreach (range(1, 4) as $index) {
            $this->question();
        }
        $state = $this->postJson('/preguntas-biblicas/partidas', ['difficulty' => 'easy', 'length' => 5])->assertOk()->json();
        $this->travel(121)->minutes();
        $this->getJson('/preguntas-biblicas/partidas/'.$state['token'])->assertGone();
    }

    public function test_unreviewed_questions_never_appear_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        foreach (range(1, 5) as $index) {
            $this->question(['review_status' => 'pending', 'is_active' => false]);
        }
        $this->get('/preguntas-biblicas')->assertOk()->assertDontSee('Vista previa editorial');
        $this->postJson('/preguntas-biblicas/partidas', ['difficulty' => 'easy', 'length' => 5, '_token' => session()->token()])->assertUnprocessable();
    }

    public function test_forty_question_session_can_be_finished_without_repeats(): void
    {
        foreach (range(1, 40) as $index) {
            $this->question();
        }
        $state = $this->postJson('/preguntas-biblicas/partidas', ['difficulty' => 'easy', 'length' => 40])->assertOk()->json();
        $base = '/preguntas-biblicas/partidas/'.$state['token'];
        $seen = [];
        foreach (range(1, 40) as $index) {
            $id = $state['question']['id'];
            $this->assertNotContains($id, $seen);
            $seen[] = $id;
            $this->postJson($base.'/respuesta', ['question_id' => $id, 'answer' => 'Dios'])->assertOk();
            $state = $this->postJson($base.'/siguiente', ['question_id' => $id])->assertOk()->json();
        }
        $this->assertTrue($state['finished']);
        $this->assertSame(40, $state['score']);
        $this->flushSession();
        $this->getJson($base)->assertGone();
    }

    public function test_editorial_review_is_local_only_and_posts_require_csrf_in_production(): void
    {
        $this->question(['review_status' => 'pending', 'is_active' => false]);
        $this->app->detectEnvironment(fn (): string => 'local');
        $this->get('/preguntas-biblicas/revision')->assertOk()->assertSee('Revisión de preguntas');
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->get('/preguntas-biblicas/revision')->assertNotFound();
        $this->postJson('/preguntas-biblicas/partidas', ['difficulty' => 'easy', 'length' => 5])->assertStatus(419);
    }

    public function test_the_quiz_landing_page_handles_an_unconfigured_database(): void
    {
        $this->mock(BibleQuiz::class)->shouldReceive('availability')->once()->andThrow(new QueryException('sqlite', 'test', [], new \Exception('Unavailable')));
        $this->get('/preguntas-biblicas')->assertOk()->assertSee('Estamos preparando este espacio');
    }
}
