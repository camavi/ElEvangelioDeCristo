<?php

namespace Tests\Feature;

use App\Models\BibleQuestion;
use App\Models\BibleQuestionTranslation;
use App\Models\LiveQuizRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveQuizTest extends TestCase
{
    use RefreshDatabase;

    private function url(LiveQuizRoom $room, string $action): string
    {
        return '/reto-en-vivo/'.$room->code.'/'.$action;
    }

    private function host(LiveQuizRoom $room): static
    {
        return $this->actingAs(User::findOrFail($room->user_id))->withSession(['live_members' => [$room->id => 'host-member']]);
    }

    public function test_creation_requires_verified_account_validates_limits_and_allows_only_one_active_room(): void
    {
        $this->get(route('live.index'))->assertOk()->assertSee('Acceder para crear');
        $data = ['name' => 'Carlos', 'difficulty' => 'easy', 'length' => 5, 'capacity' => 8, 'seconds' => 30];
        $this->post(route('live.create'), $data)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->unverified()->create())->post(route('live.create'), $data)->assertRedirect(route('verification.notice'));
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('live.create'), array_replace($data, ['capacity' => 9, 'seconds' => 0]))->assertSessionHasErrors(['capacity', 'seconds']);
        foreach (range(1, 5) as $number) {
            $question = BibleQuestion::factory()->create();
            BibleQuestionTranslation::factory()->create(['bible_question_id' => $question->id, 'prompt' => 'Pregunta '.$number]);
        }
        $this->post(route('live.create'), $data)->assertRedirect();
        $room = LiveQuizRoom::firstOrFail();
        $this->assertSame(8, $room->capacity);
        $this->assertCount(1, $room->players);
        $this->assertSame(300, $room->expires_at->timestamp - now()->timestamp);
        $this->get(route('live.show', $room->code))->assertOk()->assertSee('data-live-join', false)->assertDontSee('accepted_answers');
        $this->post(route('live.create'), $data)->assertSessionHasErrors('room');
        $this->assertDatabaseCount('eedc_live_quiz_rooms', 1);

        foreach ([120, 180, 240, 300] as $seconds) {
            $this->travel(61)->seconds();
            $room->delete();
            $this->post(route('live.create'), array_replace($data, ['seconds' => $seconds]))->assertSessionHasNoErrors()->assertRedirect();
            $room = LiveQuizRoom::firstOrFail();
            $this->assertSame($seconds, $room->seconds);
        }
    }

    public function test_guests_can_join_once_but_never_exceed_capacity_or_reuse_names(): void
    {
        $room = LiveQuizRoom::factory()->create(['capacity' => 2]);
        $this->postJson($this->url($room, 'entrar'), ['name' => 'Anfitrión'])->assertUnprocessable();
        $this->postJson($this->url($room, 'entrar'), ['name' => 'Amigo'])->assertOk()->assertJsonPath('joined', true)->assertJsonPath('host', false);
        $this->postJson($this->url($room, 'entrar'), ['name' => 'Otro nombre'])->assertOk();
        $this->assertCount(2, $room->fresh()->players);
        $this->withSession(['live_members' => []])->postJson($this->url($room, 'entrar'), ['name' => 'Tercero'])->assertConflict();
        $this->getJson($this->url($room, 'estado'))->assertOk()->assertJsonPath('joined', false)->assertJsonMissingPath('question')->assertDontSee('host-member')->assertDontSee('answers');
    }

    public function test_eight_participants_share_the_same_question_and_the_ninth_is_rejected(): void
    {
        $room = LiveQuizRoom::factory()->create();
        for ($number = 1; $number <= 7; $number++) {
            $this->withSession(['live_members' => []])->postJson($this->url($room, 'entrar'), ['name' => 'Amigo '.$number])->assertOk();
        }
        $this->assertCount(8, $room->fresh()->players);
        $guest = session('live_members.'.$room->id);
        $this->withSession(['live_members' => []])->postJson($this->url($room, 'entrar'), ['name' => 'Noveno'])->assertConflict();
        $this->host($room)->postJson($this->url($room, 'iniciar'))->assertOk();
        $this->travel(3)->seconds();
        $hostQuestion = $this->getJson($this->url($room, 'estado'))->assertOk()->json('question');
        $this->withSession(['live_members' => [$room->id => $guest]])->getJson($this->url($room, 'estado'))->assertOk()->assertJsonPath('question', $hostQuestion);
    }

    public function test_host_can_recover_room_from_another_browser_without_exposing_host_controls_to_guests(): void
    {
        $room = LiveQuizRoom::factory()->create();
        $this->get(route('live.show', $room->code))->assertOk();
        $this->assertNull(session('live_members.'.$room->id));
        $this->actingAs(User::findOrFail($room->user_id))->get(route('live.index'))->assertOk()->assertSee('Volver a mi sala activa');
        $this->get(route('live.show', $room->code))->assertOk();
        $this->getJson($this->url($room, 'estado'))->assertOk()->assertJsonPath('host', true);
    }

    public function test_waiting_room_expires_exactly_at_five_minutes_without_scheduler(): void
    {
        $room = LiveQuizRoom::factory()->create();
        $this->travel(299)->seconds();
        $this->getJson($this->url($room, 'estado'))->assertOk()->assertJsonPath('status', 'waiting');
        $this->travel(1)->seconds();
        $this->getJson($this->url($room, 'estado'))->assertOk()->assertJsonPath('status', 'expired');
        $this->postJson($this->url($room, 'entrar'), ['name' => 'Amigo'])->assertConflict();
        $this->host($room)->postJson($this->url($room, 'iniciar'))->assertConflict();
    }

    public function test_only_host_can_start_with_two_people_and_start_is_idempotent(): void
    {
        $room = LiveQuizRoom::factory()->create();
        $this->host($room)->postJson($this->url($room, 'iniciar'))->assertConflict();
        $this->withSession(['live_members' => []])->postJson($this->url($room, 'entrar'), ['name' => 'Amigo'])->assertOk();
        $this->postJson($this->url($room, 'iniciar'))->assertForbidden();
        $this->host($room)->postJson($this->url($room, 'iniciar'))->assertOk()->assertJsonPath('status', 'countdown');
        $start = $room->fresh()->starts_at->timestamp;
        $this->travel(1)->seconds();
        $this->postJson($this->url($room, 'iniciar'))->assertOk();
        $this->assertSame($start, $room->fresh()->starts_at->timestamp);
        $this->withSession(['live_members' => []])->postJson($this->url($room, 'entrar'), ['name' => 'Tardío'])->assertConflict();
    }

    public function test_server_controls_rounds_hides_answers_and_scores_and_rejects_late_or_changed_answers(): void
    {
        $room = LiveQuizRoom::factory()->create(['starts_at' => now(), 'expires_at' => now()->addSeconds(200)]);
        $base = $this->url($room, 'respuesta');
        $state = $this->host($room)->getJson($this->url($room, 'estado'))->assertOk()->assertJsonPath('status', 'question')->assertJsonMissingPath('feedback')->json();
        $data = ['index' => 0, 'question_id' => $state['question']['id'], 'answer' => 'Dios', 'score' => 999];
        $this->postJson($base, array_replace($data, ['index' => 1]))->assertConflict();
        $this->postJson($base, array_replace($data, ['question_id' => 999]))->assertUnprocessable();
        $this->postJson($base, $data)->assertOk()->assertJsonPath('answered', true)->assertJsonPath('players.0.score', 0)->assertJsonMissingPath('feedback');
        $this->postJson($base, array_replace($data, ['answer' => 'Otro']))->assertOk();
        $this->travel(30)->seconds();
        $this->postJson($base, $data)->assertConflict();
        $this->getJson($this->url($room, 'estado'))->assertOk()->assertJsonPath('status', 'review')->assertJsonPath('feedback.correct', true)->assertJsonPath('feedback.given', 'Dios')->assertJsonPath('players.0.score', 1);
        $this->travel(10)->seconds();
        $state = $this->getJson($this->url($room, 'estado'))->assertOk()->assertJsonPath('index', 1)->assertJsonPath('answered', false)->json();
        $this->postJson($base, $data)->assertConflict();
        $this->travel(30)->seconds();
        $this->getJson($this->url($room, 'estado'))->assertOk()->assertJsonPath('feedback.given', 'Sin respuesta')->assertJsonPath('feedback.correct', false);
        $this->travel(130)->seconds();
        $this->getJson($this->url($room, 'estado'))->assertOk()->assertJsonPath('status', 'finished')->assertJsonPath('players.0.score', 1)->assertJsonMissingPath('question');
        $this->postJson($base, $data)->assertConflict();
    }

    public function test_finished_battle_restores_complete_personal_review_without_exposing_other_players_answers(): void
    {
        $room = LiveQuizRoom::factory()->create(['starts_at' => now(), 'expires_at' => now()->addSeconds(200)]);
        $ids = $room->run['ids'];
        $this->host($room)->getJson($this->url($room, 'estado'))->assertJsonMissingPath('review');
        $this->postJson($this->url($room, 'respuesta'), ['index' => 0, 'question_id' => $ids[0], 'answer' => 'Dios'])->assertOk();
        $this->travel(40)->seconds();
        $this->postJson($this->url($room, 'respuesta'), ['index' => 1, 'question_id' => $ids[1], 'answer' => 'Mi respuesta equivocada'])->assertOk();
        $this->travel(160)->seconds();
        $expected = $this->getJson($this->url($room, 'estado'))->assertOk()
            ->assertJsonPath('status', 'finished')->assertJsonCount(5, 'review')
            ->assertJsonPath('review.0.correct', true)->assertJsonPath('review.0.given', 'Dios')
            ->assertJsonPath('review.1.correct', false)->assertJsonPath('review.1.given', 'Mi respuesta equivocada')
            ->assertJsonPath('review.2.correct', false)->assertJsonPath('review.2.given', 'Sin respuesta')
            ->assertJsonPath('review.2.answer', 'Dios')->assertJsonPath('review.2.verses', 'Génesis 1:1')
            ->assertJsonPath('review.2.message', 'Dios creó el mundo.')->json('review');
        foreach ($ids as $index => $id) {
            $this->assertSame($room->run['snapshot'][$id]['translations'][0]['prompt'], $expected[$index]['prompt']);
        }
        $this->getJson($this->url($room, 'estado'))->assertJsonPath('review', $expected);
        $players = $room->fresh()->players;
        $players['guest-member'] = ['name' => 'Amigo', 'host' => false, 'answers' => []];
        $room->update(['players' => $players]);
        $this->withSession(['live_members' => [$room->id => 'guest-member']])->getJson($this->url($room, 'estado'))
            ->assertJsonPath('review.1.given', 'Sin respuesta')->assertDontSee('Mi respuesta equivocada');
        $this->withSession(['live_members' => []])->getJson($this->url($room, 'estado'))
            ->assertJsonMissingPath('review')->assertDontSee('Mi respuesta equivocada');
    }

    public function test_live_mutations_require_csrf_in_production(): void
    {
        $room = LiveQuizRoom::factory()->create();
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->postJson($this->url($room, 'entrar'), ['name' => 'Amigo'])->assertStatus(419);
        $this->host($room)->postJson($this->url($room, 'iniciar'))->assertStatus(419);
        $this->postJson($this->url($room, 'respuesta'), ['index' => 0, 'question_id' => 1, 'answer' => 'Dios'])->assertStatus(419);
    }

    public function test_true_false_and_multiple_choice_reviews_use_the_frozen_answers(): void
    {
        foreach (['true_false', 'mcq'] as $type) {
            $room = LiveQuizRoom::factory()->create(['starts_at' => now(), 'expires_at' => now()->addSeconds(200)]);
            $run = $room->run;
            $id = $run['ids'][0];
            $run['snapshot'][$id]['qtype'] = $type;
            $run['snapshot'][$id]['is_true'] = true;
            $run['snapshot'][$id]['options'] = [['option_key' => 'A', 'is_correct' => true, 'translations' => ['es' => 'Dios']]];
            $run['option_orders'][$id] = $type === 'mcq' ? ['A'] : [];
            $room->update(['run' => $run]);
            $this->host($room)->postJson($this->url($room, 'respuesta'), ['index' => 0, 'question_id' => $id, 'answer' => $type === 'mcq' ? 'A' : 'true'])->assertOk()->assertJsonMissingPath('feedback');
            $this->travel(30)->seconds();
            $this->getJson($this->url($room, 'estado'))->assertOk()->assertJsonPath('feedback.correct', true)->assertJsonPath('feedback.answer', $type === 'mcq' ? 'Dios' : 'Verdadero');
        }
    }

    public function test_guests_and_other_players_cannot_answer_or_read_private_feedback_for_someone_else(): void
    {
        $room = LiveQuizRoom::factory()->create(['starts_at' => now(), 'expires_at' => now()->addSeconds(200)]);
        $id = $room->run['ids'][0];
        $this->postJson($this->url($room, 'respuesta'), ['index' => 0, 'question_id' => $id, 'answer' => 'Dios', 'member' => 'host-member'])->assertForbidden();
        $this->getJson($this->url($room, 'estado'))->assertOk()->assertJsonMissingPath('question')->assertJsonPath('host', false);
        $this->host($room)->postJson($this->url($room, 'respuesta'), ['index' => 0, 'question_id' => $id, 'answer' => 'Dios'])->assertOk();
        $this->travel(30)->seconds();
        $this->withSession(['live_members' => []])->getJson($this->url($room, 'estado'))->assertOk()->assertJsonMissingPath('feedback')->assertJsonMissingPath('question');
    }
}
