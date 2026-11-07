<?php

namespace App\Http\Controllers;

use App\BibleQuiz;
use App\LiveQuiz;
use App\Models\LiveQuizRoom;
use App\Models\User;
use App\QuizLearning;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LiveQuizController extends Controller
{
    public function index(Request $request): View
    {
        return view('live-quiz', ['room' => null, 'activeRoom' => $request->user() ? LiveQuizRoom::where('user_id', $request->user()->id)->where('expires_at', '>', now())->first() : null, 'levels' => BibleQuiz::LEVELS, 'lengths' => BibleQuiz::LENGTHS]);
    }

    public function show(Request $request, string $code): View
    {
        $room = LiveQuizRoom::where('code', $code)->firstOrFail();
        if ($request->user()?->hasVerifiedEmail() && $room->user_id === $request->user()->id) {
            $host = collect($room->players)->search(fn (array $player): bool => $player['host']);
            $request->session()->put('live_members.'.$room->id, $host);
        }

        return view('live-quiz', ['room' => $room]);
    }

    public function create(Request $request, BibleQuiz $quiz): RedirectResponse
    {
        $data = $request->validate(['types' => ['sometimes', 'required', 'array', 'min:1'], 'types.*' => ['required', 'string', 'distinct', Rule::in(array_keys(BibleQuiz::QUESTION_TYPES))], 'name' => ['required', 'string', 'max:40'], 'difficulty' => ['required', Rule::in(array_keys(BibleQuiz::LEVELS))],
            'length' => ['required', 'integer', Rule::in(BibleQuiz::LENGTHS)], 'capacity' => ['required', 'integer', 'between:2,8'], 'seconds' => ['required', 'integer', Rule::in([15, 30, 45, 60, 120, 180, 240, 300])]]);
        $run = $quiz->create($data['difficulty'], (int) $data['length'], app(QuizLearning::class)->seen($request), $data['types'] ?? null);
        $member = (string) Str::uuid();
        $room = DB::transaction(function () use ($request, $data, $run, $member): LiveQuizRoom {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            if (LiveQuizRoom::where('user_id', $request->user()->id)->where('expires_at', '>', now())->exists()) {
                throw ValidationException::withMessages(['room' => 'Ya tienes una sala activa. Espera a que termine antes de crear otra.']);
            }

            return LiveQuizRoom::create(['code' => (string) Str::uuid(), 'user_id' => $request->user()->id, 'capacity' => $data['capacity'], 'seconds' => $data['seconds'],
                'run' => $run, 'players' => [$member => ['name' => $data['name'], 'host' => true, 'answers' => []]], 'expires_at' => now()->addMinutes(5)]);
        });
        $request->session()->put('live_members.'.$room->id, $member);

        return redirect()->route('live.show', $room->code);
    }

    public function state(Request $request, LiveQuiz $live, string $code): JsonResponse
    {
        $room = LiveQuizRoom::where('code', $code)->firstOrFail();

        return $this->json($live->state($room, $this->member($request, $room)));
    }

    public function join(Request $request, LiveQuiz $live, string $code): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:40']]);

        return DB::transaction(function () use ($request, $live, $code, $data): JsonResponse {
            $room = LiveQuizRoom::where('code', $code)->lockForUpdate()->firstOrFail();
            $member = $this->member($request, $room);
            if ($member !== null) {
                return $this->json($live->state($room, $member));
            }
            abort_unless($live->phase($room)['status'] === 'waiting', 409, 'Esta sala ya no admite participantes.');
            abort_if(count($room->players) >= $room->capacity, 409, 'La sala está completa.');
            $name = trim($data['name']);
            if (collect($room->players)->contains(fn (array $player): bool => Str::lower($player['name']) === Str::lower($name))) {
                throw ValidationException::withMessages(['name' => 'Este nombre ya está en la sala. Elige otro.']);
            }
            $member = (string) Str::uuid();
            $players = $room->players;
            $players[$member] = ['name' => $name, 'host' => false, 'answers' => []];
            $room->update(['players' => $players]);
            $request->session()->put('live_members.'.$room->id, $member);

            return $this->json($live->state($room, $member));
        });
    }

    public function start(Request $request, LiveQuiz $live, string $code): JsonResponse
    {
        return DB::transaction(function () use ($request, $live, $code): JsonResponse {
            $room = LiveQuizRoom::where('code', $code)->lockForUpdate()->firstOrFail();
            $member = $this->member($request, $room);
            abort_unless($member !== null && $room->players[$member]['host'] && $room->user_id === $request->user()?->id, 403);
            if ($room->starts_at !== null) {
                return $this->json($live->state($room, $member));
            }
            abort_unless($live->phase($room)['status'] === 'waiting', 409, 'La sala ha caducado.');
            abort_if(count($room->players) < 2, 409, 'Necesitas al menos dos participantes, incluyéndote.');
            $start = now()->addSeconds(3);
            $room->update(['starts_at' => $start, 'expires_at' => $start->copy()->addSeconds(count($room->run['ids']) * ($room->seconds + LiveQuiz::REVIEW_SECONDS))]);

            return $this->json($live->state($room, $member));
        });
    }

    public function answer(Request $request, LiveQuiz $live, BibleQuiz $quiz, string $code): JsonResponse
    {
        $data = $request->validate(['index' => ['required', 'integer', 'min:0'], 'question_id' => ['required', 'integer'], 'answer' => ['required', 'string', 'max:300']]);

        return DB::transaction(function () use ($request, $live, $quiz, $code, $data): JsonResponse {
            $room = LiveQuizRoom::where('code', $code)->lockForUpdate()->firstOrFail();
            $member = $this->member($request, $room);
            abort_if($member === null, 403);
            $phase = $live->phase($room);
            abort_unless($phase['status'] === 'question' && $phase['index'] === (int) $data['index'], 409, 'El tiempo de esta pregunta ha terminado.');
            if (! isset($room->players[$member]['answers'][$phase['index']])) {
                $run = $room->run;
                $run['cursor'] = $phase['index'];
                $graded = $quiz->answer($run, (int) $data['question_id'], $data['answer']);
                $players = $room->players;
                $players[$member]['answers'][$phase['index']] = $graded['answers'][(int) $data['question_id']];
                $updates = ['players' => $players];
                if (count($players) >= 2 && collect($players)->every(fn (array $player): bool => isset($player['answers'][$phase['index']]))) {
                    $run = $room->run;
                    $run['early_closures'][$phase['index']] = now()->timestamp;
                    $updates['run'] = $run;
                    $updates['expires_at'] = $room->expires_at->subSeconds($phase['deadline'] - now()->timestamp);
                }
                $room->update($updates);
            }

            return $this->json($live->state($room, $member));
        });
    }

    private function member(Request $request, LiveQuizRoom $room): ?string
    {
        $member = $request->session()->get('live_members.'.$room->id);
        if (! is_string($member) || ! isset($room->players[$member])) {
            return null;
        }
        if ($room->players[$member]['host'] && $room->user_id !== $request->user()?->id) {
            return null;
        }

        return $member;
    }

    private function json(array $state): JsonResponse
    {
        if (isset($state['question']['prompt'])) {
            app(QuizLearning::class)->remember(request(), $state['question']['prompt']);
        }

        return response()->json($state)->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
