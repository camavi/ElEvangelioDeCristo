<?php

namespace App;

use App\Models\LiveQuizRoom;

class LiveQuiz
{
    public function __construct(private BibleQuiz $quiz) {}

    public function phase(LiveQuizRoom $room): array
    {
        $now = now()->timestamp;
        if ($room->starts_at === null) {
            return ['status' => $now >= $room->expires_at->timestamp ? 'expired' : 'waiting', 'index' => 0, 'deadline' => $room->expires_at->timestamp];
        }
        $elapsed = $now - $room->starts_at->timestamp;
        $index = max(0, (int) floor($elapsed / ($room->seconds + 5)));
        if ($elapsed < 0) {
            return ['status' => 'countdown', 'index' => 0, 'deadline' => $room->starts_at->timestamp];
        }
        if ($index >= count($room->run['ids'])) {
            return ['status' => 'finished', 'index' => count($room->run['ids']), 'deadline' => $room->expires_at->timestamp];
        }
        $deadline = $room->starts_at->timestamp + $index * ($room->seconds + 5) + $room->seconds;

        return ['status' => $now < $deadline ? 'question' : 'review', 'index' => $index, 'deadline' => $now < $deadline ? $deadline : $deadline + 5];
    }

    public function state(LiveQuizRoom $room, ?string $member): array
    {
        $phase = $this->phase($room);
        $completed = $phase['index'] + ($phase['status'] === 'review' ? 1 : 0);
        $players = collect($room->players)->map(function (array $player, string $id) use ($member, $completed): array {
            return ['name' => $player['name'], 'host' => $player['host'], 'you' => $id === $member,
                'score' => collect($player['answers'])->filter(fn (array $answer, int $round): bool => $round < $completed && $answer['correct'])->count()];
        })->sortByDesc('score')->values()->all();
        $state = $phase + ['server_time' => now()->timestamp, 'players' => $players, 'capacity' => $room->capacity, 'seconds' => $room->seconds,
            'total' => count($room->run['ids']), 'difficulty' => BibleQuiz::LEVELS[$room->run['difficulty']],
            'joined' => $member !== null, 'host' => $member !== null && ($room->players[$member]['host'] ?? false)];
        if ($member !== null && in_array($phase['status'], ['question', 'review'], true)) {
            $run = $room->run;
            $run['cursor'] = $phase['index'];
            $state['question'] = $this->quiz->state($run)['question'];
            $state['answered'] = isset($room->players[$member]['answers'][$phase['index']]);
            if ($phase['status'] === 'review') {
                $id = $run['ids'][$run['cursor']];
                $question = $run['snapshot'][$id];
                $placeholder = match ($question['qtype']) {
                    'true_false' => 'true',
                    'mcq' => $question['options'][0]['option_key'],
                    default => '—',
                };
                $graded = $this->quiz->answer($run, $id, $placeholder)['answers'][$id];
                $state['feedback'] = $room->players[$member]['answers'][$phase['index']] ?? array_replace($graded, ['correct' => false, 'given' => 'Sin respuesta']);
            }
        }

        if ($member !== null && $phase['status'] === 'finished') {
            $own = collect($players)->firstWhere('you', true);
            $state['share'] = app(ResultShare::class)->forScore('batalla', $room->run['difficulty'], $own['score'], $state['total']);
        }

        return $state;
    }
}
