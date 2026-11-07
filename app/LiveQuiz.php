<?php

namespace App;

use App\Models\LiveQuizRoom;

class LiveQuiz
{
    public const REVIEW_SECONDS = 10;

    public function __construct(private BibleQuiz $quiz) {}

    public function phase(LiveQuizRoom $room): array
    {
        $now = now()->timestamp;
        if ($room->starts_at === null) {
            return ['status' => $now >= $room->expires_at->timestamp ? 'expired' : 'waiting', 'index' => 0, 'deadline' => $room->expires_at->timestamp];
        }
        $start = $room->starts_at->timestamp;
        if ($now < $start) {
            return ['status' => 'countdown', 'index' => 0, 'deadline' => $start];
        }
        foreach ($room->run['ids'] as $index => $id) {
            $deadline = $room->run['early_closures'][$index] ?? ($start + $room->seconds);
            if ($now < $deadline + self::REVIEW_SECONDS) {
                return ['status' => $now < $deadline ? 'question' : 'review', 'index' => $index, 'deadline' => $now < $deadline ? $deadline : $deadline + self::REVIEW_SECONDS];
            }
            $start = $deadline + self::REVIEW_SECONDS;
        }

        return ['status' => 'finished', 'index' => count($room->run['ids']), 'deadline' => $room->expires_at->timestamp];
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
            if (($state['question']['format'] ?? null) === 'who_am_i') {
                $elapsed = max(0, now()->timestamp - ($phase['deadline'] - $room->seconds));
                $revealed = $phase['status'] === 'review' ? 2 : min(2, (int) floor($elapsed / ($room->seconds / 3)));
                $state['question']['clues'] = array_slice($state['question']['clues'], 0, $revealed);
                $state['question']['hint'] = null;
            }
            $state['answered'] = isset($room->players[$member]['answers'][$phase['index']]);
            if ($phase['status'] === 'review') {
                $state['feedback'] = $this->feedback($room, $member, $phase['index']);
            }
        }

        if ($member !== null && $phase['status'] === 'finished') {
            $state['review'] = [];
            foreach (array_keys($room->run['ids']) as $index) {
                $state['review'][] = $this->feedback($room, $member, $index);
            }
            $own = collect($players)->firstWhere('you', true);
            $state['share'] = app(ResultShare::class)->forScore('batalla', $room->run['difficulty'], $own['score'], $state['total']);
        }

        return $state;
    }

    private function feedback(LiveQuizRoom $room, string $member, int $index): array
    {
        if (isset($room->players[$member]['answers'][$index])) {
            return $room->players[$member]['answers'][$index];
        }
        $run = $room->run;
        $run['cursor'] = $index;
        $id = $run['ids'][$run['cursor']];
        $question = $run['snapshot'][$id];
        $placeholder = match ($question['qtype']) {
            'true_false' => 'true',
            'multi_select' => json_encode([$question['options'][0]['option_key']], JSON_THROW_ON_ERROR),
            'matching' => $question['accepted_answers'][0]['answer'],
            'ordering' => json_encode(array_column($question['options'], 'option_key'), JSON_THROW_ON_ERROR),
            'mcq' => $question['options'][0]['option_key'],
            default => '—',
        };
        $graded = $this->quiz->answer($run, $id, $placeholder)['answers'][$id];

        return $room->players[$member]['answers'][$index] ?? array_replace($graded, ['correct' => false, 'given' => 'Sin respuesta']);
    }
}
