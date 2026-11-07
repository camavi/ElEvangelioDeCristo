<?php

namespace Tests\Feature;

use App\Models\LiveQuizRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveQuizEarlyCloseTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_answer_ends_the_round_early_and_preserves_ten_seconds_of_review(): void
    {
        $this->freezeTime();
        $room = LiveQuizRoom::factory()->create(['seconds' => 300, 'starts_at' => now(), 'expires_at' => now()->addSeconds(1550)]);
        $players = $room->players;
        $players['guest'] = ['name' => 'Amigo', 'host' => false, 'answers' => []];
        $room->update(['players' => $players]);
        $this->actingAs(User::findOrFail($room->user_id));
        $base = '/reto-en-vivo/'.$room->code;
        foreach ([0, 1] as $index) {
            $answer = ['index' => $index, 'question_id' => $room->run['ids'][$index], 'answer' => 'Dios'];
            $this->travel(10)->seconds();
            $this->withSession(['live_members' => [$room->id => 'host-member']])->postJson($base.'/respuesta', $answer)
                ->assertOk()->assertJsonPath('status', 'question')->assertJsonMissingPath('feedback');
            $this->withSession(['live_members' => [$room->id => 'guest']])->postJson($base.'/respuesta', $answer)
                ->assertOk()->assertJsonPath('status', 'review')->assertJsonPath('feedback.correct', true)->assertJsonPath('deadline', now()->timestamp + 10);
            $this->postJson($base.'/respuesta', $answer)->assertConflict();
            $this->travel(9)->seconds();
            $this->getJson($base.'/estado')->assertOk()->assertJsonPath('status', 'review');
            $this->travel(1)->seconds();
            $this->getJson($base.'/estado')->assertOk()->assertJsonPath('status', 'question')->assertJsonPath('index', $index + 1)
                ->assertJsonPath('deadline', now()->timestamp + 300)->assertJsonMissingPath('feedback');
        }
        $this->assertSame(now()->addSeconds(930)->timestamp, $room->fresh()->expires_at->timestamp);
        $this->travel(300)->seconds();
        $this->getJson($base.'/estado')->assertOk()->assertJsonPath('status', 'review')->assertJsonPath('feedback.given', 'Sin respuesta');
        $this->travel(630)->seconds();
        $this->getJson($base.'/estado')->assertOk()->assertJsonPath('status', 'finished');
    }
}
