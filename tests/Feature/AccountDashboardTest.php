<?php

namespace Tests\Feature;

use App\Models\BibleQuestion;
use App\Models\BibleQuestionTranslation;
use App\Models\QuizAttempt;
use App\Models\SavedResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function questions(): void
    {
        foreach (range(1, 5) as $number) {
            $question = BibleQuestion::factory()->create();
            BibleQuestionTranslation::factory()->create(['bible_question_id' => $question->id, 'prompt' => 'Pregunta de prueba '.$number]);
        }
    }

    private function complete(array $state): array
    {
        $base = '/preguntas-biblicas/partidas/'.$state['token'];
        $last = null;
        foreach (range(1, 5) as $index) {
            $last = $state['question']['id'];
            $this->postJson($base.'/respuesta', ['question_id' => $last, 'answer' => $index <= 3 ? 'Dios' : 'incorrecta', 'score' => 500])->assertOk();
            $state = $this->postJson($base.'/siguiente', ['question_id' => $last, 'score' => 500])->assertOk()->json();
        }

        return [$state, $base, $last];
    }

    public function test_dashboard_has_honest_empty_states_and_private_headers(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/mi-espacio')->assertOk()->assertSee('Tu próximo descubrimiento empieza aquí')->assertSee('Un lugar para lo que te inspira')
            ->assertViewHas('stats', fn (array $stats): bool => $stats === ['attempts' => 0, 'questions' => 0, 'accuracy' => null, 'best' => null, 'saved' => 0])
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_dashboard_stats_are_weighted_and_only_include_the_current_user(): void
    {
        $user = User::factory()->create();
        QuizAttempt::factory()->create(['user_id' => $user->id, 'question_count' => 5, 'score' => 5]);
        QuizAttempt::factory()->create(['user_id' => $user->id, 'difficulty' => 'hard', 'question_count' => 40, 'score' => 20]);
        QuizAttempt::factory()->create(['question_count' => 40, 'score' => 0]);
        SavedResource::factory()->create(['user_id' => $user->id]);
        SavedResource::factory()->create();
        $this->actingAs($user)->get('/mi-espacio')->assertOk()->assertViewHas('stats', fn (array $stats): bool => $stats === ['attempts' => 2, 'questions' => 45, 'accuracy' => 56, 'best' => 100, 'saved' => 1]);
    }

    public function test_completed_quiz_is_saved_once_with_the_server_score_and_snapshot(): void
    {
        $this->questions();
        $user = User::factory()->create();
        $state = $this->actingAs($user)->postJson('/preguntas-biblicas/partidas', ['difficulty' => 'easy', 'length' => 5])->assertOk()->json();
        [$result, $base, $last] = $this->complete($state);
        $this->assertTrue($result['history_saved']);
        $this->assertSame(3, $result['score']);
        $this->assertDatabaseCount('eedc_quiz_attempts', 1);
        $attempt = QuizAttempt::firstOrFail();
        $this->assertSame($user->id, $attempt->user_id);
        $this->assertSame(3, $attempt->score);
        $this->assertCount(5, $attempt->answers);
        $this->postJson($base.'/siguiente', ['question_id' => $last])->assertOk()->assertJsonPath('history_saved', true);
        $this->getJson($base)->assertOk()->assertJsonPath('history_url', route('account.attempt', $attempt->id));
        $this->assertDatabaseCount('eedc_quiz_attempts', 1);
        BibleQuestion::query()->delete();
        $this->get($result['history_url'])->assertOk()->assertSee('Pregunta de prueba')->assertSee('3 de 5 respuestas correctas');
    }

    public function test_guest_quiz_still_works_and_is_not_retroactively_claimed_after_login(): void
    {
        $this->questions();
        $state = $this->postJson('/preguntas-biblicas/partidas', ['difficulty' => 'easy', 'length' => 5])->assertOk()->json();
        $this->actingAs(User::factory()->create());
        [$result] = $this->complete($state);
        $this->assertFalse($result['history_saved']);
        $this->assertDatabaseCount('eedc_quiz_attempts', 0);
    }

    public function test_partially_played_quizzes_are_not_saved_or_exposed_to_another_user(): void
    {
        $this->questions();
        $owner = User::factory()->create();
        $state = $this->actingAs($owner)->postJson('/preguntas-biblicas/partidas', ['difficulty' => 'easy', 'length' => 5])->assertOk()->json();
        $base = '/preguntas-biblicas/partidas/'.$state['token'];
        $this->postJson($base.'/respuesta', ['question_id' => $state['question']['id'], 'answer' => 'Dios'])->assertOk();
        $this->assertDatabaseCount('eedc_quiz_attempts', 0);
        $this->actingAs(User::factory()->create())->getJson($base)->assertGone();
        $this->postJson($base.'/siguiente', ['question_id' => $state['question']['id']])->assertGone();
        $this->assertDatabaseCount('eedc_quiz_attempts', 0);
    }

    public function test_history_pages_enforce_ownership_filtering_and_pagination(): void
    {
        $user = User::factory()->create();
        QuizAttempt::factory()->count(11)->create(['user_id' => $user->id]);
        $other = QuizAttempt::factory()->create(['difficulty' => 'ultra']);
        $this->actingAs($user)->get('/mi-espacio/retos')->assertOk()->assertViewHas('attempts', fn ($attempts): bool => $attempts->total() === 11 && $attempts->count() === 10);
        $this->get('/mi-espacio/retos?page=2')->assertOk()->assertViewHas('attempts', fn ($attempts): bool => $attempts->count() === 1);
        $this->get('/mi-espacio/retos?difficulty=ultra')->assertOk()->assertViewHas('attempts', fn ($attempts): bool => $attempts->total() === 0);
        $this->get('/mi-espacio/retos/'.$other->id)->assertNotFound();
    }

    public function test_favorites_are_validated_idempotent_and_scoped_to_the_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/mi-espacio/favoritos', ['type' => 'study', 'key' => 'que-es-el-evangelio', 'user_id' => 99999])->assertRedirect();
        $this->post('/mi-espacio/favoritos', ['type' => 'study', 'key' => 'que-es-el-evangelio'])->assertRedirect();
        $this->post('/mi-espacio/favoritos', ['type' => 'praise', 'key' => '014'])->assertRedirect();
        $this->post('/mi-espacio/favoritos', ['type' => 'praise', 'key' => '14'])->assertRedirect();
        $this->assertDatabaseCount('eedc_saved_resources', 2);
        $this->assertSame(2, $user->savedResources()->count());
        $this->get('/mi-espacio/favoritos')->assertOk()->assertSee('¿Qué es el Evangelio?')->assertSee('Mi Roca es Cristo');
        $this->get('/mi-espacio/favoritos?type=study')->assertOk()->assertDontSee('Mi Roca es Cristo');
        $this->get('/estudios/que-es-el-evangelio')->assertOk()->assertSee('Guardado · Quitar');
        $other = SavedResource::factory()->create();
        $this->delete('/mi-espacio/favoritos/'.$other->id)->assertNotFound();
        $this->assertDatabaseHas('eedc_saved_resources', ['id' => $other->id]);
        $own = $user->savedResources()->first();
        $this->delete('/mi-espacio/favoritos/'.$own->id)->assertRedirect();
        $this->assertDatabaseMissing('eedc_saved_resources', ['id' => $own->id]);
    }

    public function test_missing_and_unsafe_resources_cannot_be_saved_and_removed_content_is_handled(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/mi-espacio/favoritos', ['type' => 'url', 'key' => 'https://attacker.example'])->assertUnprocessable();
        $this->postJson('/mi-espacio/favoritos', ['type' => 'study', 'key' => 'missing'])->assertNotFound();
        $this->postJson('/mi-espacio/favoritos', ['type' => 'praise', 'key' => '999999'])->assertNotFound();
        SavedResource::factory()->create(['user_id' => $user->id, 'resource_key' => 'no-longer-available']);
        $this->get('/mi-espacio/favoritos')->assertOk()->assertSee('Este contenido ya no está en el catálogo');
    }

    public function test_guests_and_unverified_accounts_cannot_access_personal_activity(): void
    {
        $this->get('/mi-espacio/retos')->assertRedirect(route('login'));
        $this->get('/mi-espacio/favoritos')->assertRedirect(route('login'));
        $this->post('/mi-espacio/favoritos', ['type' => 'study', 'key' => 'que-es-el-evangelio'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->unverified()->create())->get('/mi-espacio/favoritos')->assertRedirect(route('verification.notice'));
        $this->post('/mi-espacio/favoritos', ['type' => 'study', 'key' => 'que-es-el-evangelio'])->assertRedirect(route('verification.notice'));
        $this->assertDatabaseCount('eedc_saved_resources', 0);
    }
}
