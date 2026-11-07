<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use App\Models\BibleQuestionTranslation;
use App\Models\LiveQuizRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveQuizQuestionTypesTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_uses_only_selected_formats_and_preserves_selection_on_error(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('live.index'))->assertOk()->assertSee('Tipos de preguntas')->assertDontSee('Respuesta libre')->assertSee('name="types[]"', false);
        foreach (range(1, 5) as $number) {
            foreach ([['creation'], ['who-am-i']] as $tags) {
                $question = BibleQuestion::factory()->create(['qtype' => 'mcq', 'tags' => $tags]);
                BibleQuestionTranslation::factory()->create(['bible_question_id' => $question->id, 'prompt' => implode('-', $tags).' '.$number]);
            }
        }
        $data = ['name' => 'Carlos', 'difficulty' => 'easy', 'length' => 5, 'capacity' => 8, 'seconds' => 30, 'types' => ['who-am-i']];
        $this->post(route('live.create'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $room = LiveQuizRoom::firstOrFail();
        $this->assertCount(5, $room->run['snapshot']);
        foreach ($room->run['snapshot'] as $question) {
            $this->assertContains('who-am-i', $question['tags']);
        }
        $room->delete();
        $this->post(route('live.create'), array_replace($data, ['types' => ['matching']]))->assertSessionHasErrors('length');
        $this->post(route('live.create'), array_replace($data, ['types' => '']))->assertSessionHasErrors('types');
        $this->travel(61)->seconds();
        $this->post(route('live.create'), array_replace($data, ['types' => ['invalid']]))->assertSessionHasErrors('types.0');
        $run = app(BibleQuiz::class)->create('easy', 10);
        $this->assertCount(10, $run['ids']);
        $run = app(BibleQuiz::class)->create('easy', 5, [], ['mcq']);
        foreach ($run['snapshot'] as $question) {
            $this->assertNotContains('who-am-i', $question['tags']);
        }
    }
}
