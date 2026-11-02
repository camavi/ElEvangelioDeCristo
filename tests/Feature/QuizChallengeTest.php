<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use App\Models\BibleQuestionTranslation;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class QuizChallengeTest extends TestCase
{
    use RefreshDatabase;

    private function attempt(): QuizAttempt
    {
        foreach (range(1, 5) as $number) {
            $question = BibleQuestion::factory()->create();
            BibleQuestionTranslation::factory()->create(['bible_question_id' => $question->id, 'prompt' => 'Descubrimiento '.$number]);
        }
        $run = app(BibleQuiz::class)->create('easy', 5);

        return QuizAttempt::factory()->create(['question_snapshot' => $run['snapshot']]);
    }

    public function test_only_verified_owner_can_publish_and_link_is_stable(): void
    {
        $attempt = $this->attempt();
        $url = route('account.challenge', $attempt->id);
        $this->post($url, ['name' => 'Carlos'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->unverified()->create())->post($url, ['name' => 'Carlos'])->assertRedirect(route('verification.notice'));
        $this->actingAs(User::factory()->create())->post($url, ['name' => 'Carlos'])->assertNotFound();
        $this->actingAs($attempt->user)->post($url, ['name' => 'Carlos', 'score' => 100])->assertRedirect(route('account.attempt', $attempt->id));
        $uuid = $attempt->fresh()->challenge_uuid;
        $this->assertTrue(Str::isUuid($uuid));
        $this->post($url, ['name' => 'Un amigo'])->assertRedirect();
        $this->assertSame($uuid, $attempt->fresh()->challenge_uuid);
        $this->assertSame(3, $attempt->fresh()->score);
        $this->get(route('account.attempt', $attempt->id))->assertOk()->assertSee('WhatsApp')->assertSee('Telegram');
    }

    public function test_public_invitation_is_private_by_default_and_has_social_metadata(): void
    {
        $attempt = $this->attempt();
        $this->get(route('quiz.challenge', (string) Str::uuid()))->assertNotFound();
        $attempt->update(['challenge_uuid' => (string) Str::uuid(), 'challenge_name' => 'Carlos & amigos']);
        $this->get(route('quiz.challenge', $attempt->challenge_uuid))->assertOk()->assertSee('Carlos &amp; amigos', false)->assertSee('og:title', false)->assertDontSee($attempt->user->email)->assertDontSee('accepted_answers')->assertDontSee('Dios creó los cielos');
    }

    public function test_guest_plays_frozen_questions_and_comparison_uses_server_scores(): void
    {
        $attempt = $this->attempt();
        $attempt->update(['challenge_uuid' => (string) Str::uuid(), 'challenge_name' => 'Carlos']);
        $ids = array_keys($attempt->question_snapshot);
        BibleQuestion::query()->delete();
        $state = $this->postJson(route('quiz.start'), ['challenge' => $attempt->challenge_uuid, 'length' => 40, 'difficulty' => 'ultra'])->assertOk()->json();
        $base = '/preguntas-biblicas/partidas/'.$state['token'];
        $seen = [];
        for ($index = 0; $index < 5; $index++) {
            $id = $state['question']['id'];
            $seen[] = $id;
            $this->assertArrayNotHasKey('accepted_answers', $state['question']);
            $this->assertArrayNotHasKey('challenge', $state);
            $this->postJson($base.'/respuesta', ['question_id' => $id, 'answer' => 'Dios'])->assertOk()->assertJsonPath('feedback.correct', true);
            $state = $this->postJson($base.'/siguiente', ['question_id' => $id, 'score' => 900])->assertOk()->json();
        }
        sort($ids);
        sort($seen);
        $this->assertSame($ids, $seen);
        $this->assertSame(5, $state['score']);
        $this->assertSame(['name' => 'Carlos', 'score' => 3], $state['challenge']);
        $this->assertFalse($state['history_saved']);
        $this->assertDatabaseCount('eedc_quiz_attempts', 1);
        $this->postJson($base.'/siguiente', ['question_id' => $id])->assertOk()->assertJsonPath('score', 5);
    }

    public function test_logged_in_friend_keeps_comparison_in_private_history(): void
    {
        $attempt = $this->attempt();
        $attempt->update(['challenge_uuid' => (string) Str::uuid(), 'challenge_name' => 'Carlos']);
        $friend = User::factory()->create();
        $state = $this->actingAs($friend)->postJson(route('quiz.start'), ['challenge' => $attempt->challenge_uuid])->assertOk()->json();
        $base = '/preguntas-biblicas/partidas/'.$state['token'];
        for ($index = 0; $index < 5; $index++) {
            $id = $state['question']['id'];
            $this->postJson($base.'/respuesta', ['question_id' => $id, 'answer' => 'Dios'])->assertOk();
            $state = $this->postJson($base.'/siguiente', ['question_id' => $id])->assertOk()->json();
        }
        $this->assertTrue($state['history_saved']);
        $saved = $friend->quizAttempts()->firstOrFail();
        $this->assertSame(['name' => 'Carlos', 'score' => 3], $saved->challenge_opponent);
        $this->get($state['history_url'])->assertOk()->assertSee('¡Has superado el reto!')->assertSee('Carlos');
        $this->actingAs($attempt->user)->get($state['history_url'])->assertNotFound();
    }

    public function test_legacy_results_cannot_publish_an_inexact_challenge(): void
    {
        $attempt = QuizAttempt::factory()->create();
        $this->actingAs($attempt->user)->from(route('account.attempt', $attempt->id))->post(route('account.challenge', $attempt->id), ['name' => 'Carlos'])->assertSessionHasErrors('challenge');
        $this->assertNull($attempt->fresh()->challenge_uuid);
    }
}
