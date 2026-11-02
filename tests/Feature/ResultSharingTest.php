<?php

namespace Tests\Feature;

use App\Models\BibleQuestion;
use App\Models\BibleQuestionTranslation;
use App\Models\LiveQuizRoom;
use App\ResultShare;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ResultSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_score_has_social_metadata_and_no_private_identity(): void
    {
        foreach (['reto', 'batalla'] as $mode) {
            $share = app(ResultShare::class)->forScore($mode, 'easy', 4, 5);
            $this->get($share['url'])->assertOk()->assertSee('4 de 5 aciertos')->assertSee('og:title', false)
                ->assertSee('og:url', false)->assertSee('Facebook')->assertSee('WhatsApp')->assertSee('Telegram')
                ->assertSee(e($share['url']), false)->assertDontSee('accepted_answers')->assertDontSee('user_id')
                ->assertSee($mode === 'batalla' ? 'Crear mi batalla' : 'Comenzar mi reto');
            $this->get($share['url'].'&fbclid=tracking&score=5')->assertForbidden();
            $this->get($share['url'].'&fbclid=tracking&utm_source=facebook')->assertOk();
        }
    }

    public function test_forged_scores_modes_and_invalid_totals_are_rejected(): void
    {
        $share = app(ResultShare::class)->forScore('reto', 'easy', 4, 5);
        $this->get(str_replace('/4/5', '/5/5', $share['url']))->assertForbidden();
        $this->get(str_replace('/reto/', '/batalla/', $share['url']))->assertForbidden();
        $this->get(route('result.shared', ['mode' => 'reto', 'difficulty' => 'easy', 'score' => 4, 'total' => 5]))->assertForbidden();
        $this->get(URL::signedRoute('result.shared', ['mode' => 'reto', 'difficulty' => 'easy', 'score' => 6, 'total' => 5]))->assertNotFound();
        $this->get(URL::signedRoute('result.shared', ['mode' => 'reto', 'difficulty' => 'easy', 'score' => 1, 'total' => 3]))->assertNotFound();
    }

    public function test_guest_can_share_only_after_finishing_and_score_is_server_derived(): void
    {
        foreach (range(1, 5) as $number) {
            $question = BibleQuestion::factory()->create();
            BibleQuestionTranslation::factory()->create(['bible_question_id' => $question->id, 'prompt' => 'Pregunta '.$number]);
        }
        $state = $this->postJson(route('quiz.start'), ['difficulty' => 'easy', 'length' => 5])->assertOk()->assertJsonMissingPath('share')->json();
        $base = '/preguntas-biblicas/partidas/'.$state['token'];
        for ($index = 0; $index < 5; $index++) {
            $id = $state['question']['id'];
            $this->postJson($base.'/respuesta', ['question_id' => $id, 'answer' => $index < 4 ? 'Dios' : 'incorrecta'])->assertOk()->assertJsonMissingPath('share');
            $state = $this->postJson($base.'/siguiente', ['question_id' => $id, 'score' => 500])->assertOk()->json();
        }
        $this->assertFalse($state['history_saved']);
        $this->assertSame(4, $state['score']);
        $this->assertStringContainsString('/reto/easy/4/5?', $state['share']['url']);
        $this->get($state['share']['url'])->assertOk()->assertSee('4 de 5 aciertos')->assertDontSee('Pregunta 1')->assertDontSee('Dios creó');
    }

    public function test_live_sharing_is_only_available_for_a_finished_participant(): void
    {
        $room = LiveQuizRoom::factory()->create(['players' => ['guest' => ['name' => 'Nombre privado', 'host' => false, 'answers' => [['correct' => true], ['correct' => true], ['correct' => false]]]], 'starts_at' => now(), 'expires_at' => now()->addSeconds(175)]);
        $base = '/reto-en-vivo/'.$room->code.'/estado';
        $this->withSession(['live_members' => [$room->id => 'guest']])->getJson($base)->assertOk()->assertJsonMissingPath('share');
        $this->travel(175)->seconds();
        $state = $this->getJson($base)->assertOk()->assertJsonPath('status', 'finished')->json();
        $this->assertStringContainsString('/batalla/easy/2/5?', $state['share']['url']);
        $this->assertStringNotContainsString('Nombre', $state['share']['url']);
        $this->get($state['share']['url'])->assertOk()->assertSee('2 de 5 aciertos')->assertDontSee('Nombre privado');
        $this->withSession(['live_members' => []])->getJson($base)->assertOk()->assertJsonMissingPath('share');
    }
}
