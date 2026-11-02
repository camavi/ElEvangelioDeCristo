<?php

namespace Database\Factories;

use App\BibleQuiz;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class LiveQuizRoomFactory extends Factory
{
    public function definition(): array
    {
        $snapshot = [];
        foreach (range(1, 5) as $id) {
            $snapshot[$id] = ['id' => $id, 'qtype' => 'free', 'accepted_answers' => [['answer' => 'Dios']], 'verses' => 'Génesis 1:1',
                'translations' => [['lang' => 'es', 'prompt' => 'Pregunta '.$id, 'hint' => null, 'answer_text' => 'Dios', 'message' => 'Dios creó el mundo.']], 'options' => []];
        }

        return ['code' => (string) Str::uuid(), 'user_id' => User::factory(), 'capacity' => 8, 'seconds' => 30,
            'run' => app(BibleQuiz::class)->challengeRun($snapshot, 'easy'),
            'players' => ['host-member' => ['name' => 'Anfitrión', 'host' => true, 'answers' => []]], 'starts_at' => null, 'expires_at' => now()->addMinutes(2)];
    }
}
