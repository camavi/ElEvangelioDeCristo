<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use App\Models\BibleQuestionTranslation;
use App\Models\QuizAttempt;
use App\Models\User;
use App\QuizLearning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizLearningTest extends TestCase
{
    use RefreshDatabase;

    private function pool(int $count = 10): void
    {
        foreach (range(1, $count) as $number) {
            $question = BibleQuestion::factory()->create();
            BibleQuestionTranslation::factory()->create(['bible_question_id' => $question->id, 'prompt' => 'Pregunta de aprendizaje '.$number]);
        }
    }

    private function attempt(User $user, array $run, bool $correct): QuizAttempt
    {
        $quiz = app(BibleQuiz::class);
        $answers = [];
        foreach ($run['ids'] as $id) {
            $one = $quiz->challengeRun([$id => $run['snapshot'][$id]], $run['difficulty']);
            $answers[] = $quiz->answer($one, $id, $correct ? 'Dios' : 'incorrecta')['answers'][$id];
        }

        return QuizAttempt::factory()->create(['user_id' => $user->id, 'difficulty' => $run['difficulty'], 'question_count' => count($answers), 'score' => $correct ? count($answers) : 0, 'question_snapshot' => $run['snapshot'], 'answers' => $answers]);
    }

    public function test_registered_players_get_unseen_questions_before_previously_answered_ones(): void
    {
        $this->pool();
        $user = User::factory()->create();
        $run = app(BibleQuiz::class)->create('easy', 5);
        $this->attempt($user, $run, true);
        $this->actingAs($user)->postJson(route('quiz.start'), ['difficulty' => 'easy', 'length' => 5])->assertOk();
        $newRun = collect(session('bible_runs'))->last();
        $this->assertEmpty(array_intersect($run['ids'], $newRun['ids']));
        $this->assertCount(5, $newRun['ids']);
        $allSeen = app(QuizLearning::class)->seen(request());
        $this->assertCount(5, app(BibleQuiz::class)->create('easy', 5, $allSeen)['ids']);
    }

    public function test_guests_remember_only_displayed_questions_and_do_not_share_history_with_an_account(): void
    {
        $this->pool();
        $state = $this->postJson(route('quiz.start'), ['difficulty' => 'easy', 'length' => 5])->assertOk()->json();
        $seen = session('quiz_seen.guest');
        $this->assertCount(1, $seen);
        $next = $this->postJson(route('quiz.start'), ['difficulty' => 'easy', 'length' => 5])->assertOk()->json();
        $this->assertNotContains($state['question']['id'], session('bible_runs.'.$next['token'])['ids']);
        $this->actingAs(User::factory()->create());
        $this->assertSame([], app(QuizLearning::class)->seen(request()));
    }

    public function test_format_stats_and_pending_mistakes_belong_only_to_the_owner_and_resolve_on_later_success(): void
    {
        $this->pool();
        $user = User::factory()->create();
        $run = app(BibleQuiz::class)->create('easy', 5);
        $this->attempt($user, $run, false);
        $this->attempt(User::factory()->create(), $run, true);
        $learning = app(QuizLearning::class)->progress($user);
        $this->assertCount(5, $learning['pending']);
        $this->assertSame(['questions' => 5, 'correct' => 0], $learning['formats']['free']);
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Tu precisión por formato')->assertSee('5 preguntas pendientes de repaso');
        $this->get(route('account.practice', ['repaso' => 'easy']))->assertOk()->assertSee('Repasa lo que estás descubriendo')->assertHeader('Cache-Control', 'no-store, private');
        $state = $this->postJson(route('quiz.start'), ['mode' => 'practice', 'difficulty' => 'easy', 'length' => 40, 'user_id' => 999])->assertOk()->assertJsonPath('total', 5)->json();
        $this->assertSame($user->id, session('bible_runs.'.$state['token'])['user_id']);
        foreach (range(1, 5) as $step) {
            $this->postJson(route('quiz.answer', $state['token']), ['question_id' => $state['question']['id'], 'answer' => 'Dios'])->assertOk();
            $state = $this->postJson(route('quiz.next', $state['token']), ['question_id' => $state['question']['id']])->assertOk()->json() + ['token' => $state['token']];
        }
        $this->assertTrue($state['finished']);
        $this->assertEmpty(app(QuizLearning::class)->progress($user)['pending']);
        $this->assertSame(['questions' => 10, 'correct' => 5], app(QuizLearning::class)->progress($user)['formats']['free']);
        $this->postJson(route('quiz.start'), ['mode' => 'practice', 'difficulty' => 'easy'])->assertUnprocessable();
    }

    public function test_practice_never_uses_another_users_errors_and_supports_a_single_frozen_question(): void
    {
        $this->pool(5);
        $quiz = app(BibleQuiz::class);
        $run = $quiz->create('easy', 5);
        $id = $run['ids'][0];
        $one = $quiz->challengeRun([$id => $run['snapshot'][$id]], 'easy');
        $owner = User::factory()->create();
        $this->attempt($owner, $one, false);
        $this->postJson(route('quiz.start'), ['mode' => 'practice', 'difficulty' => 'easy'])->assertForbidden();
        $this->actingAs(User::factory()->create())->postJson(route('quiz.start'), ['mode' => 'practice', 'difficulty' => 'easy'])->assertUnprocessable();
        BibleQuestion::query()->delete();
        $this->actingAs($owner)->postJson(route('quiz.start'), ['mode' => 'practice', 'difficulty' => 'easy'])->assertOk()->assertJsonPath('total', 1)->assertJsonPath('question.id', $id);
    }
}
