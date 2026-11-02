<?php

namespace App\Http\Controllers;

use App\BibleQuiz;
use App\Models\QuizAttempt;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class QuizChallengeController extends Controller
{
    public function store(Request $request, int $attempt): RedirectResponse
    {
        $result = $request->user()->quizAttempts()->findOrFail($attempt);
        $data = $request->validate(['name' => ['required', 'string', 'max:60']]);
        if (! $result->question_snapshot) {
            return back()->withErrors(['challenge' => 'Completa un nuevo reto para crear una invitación con las mismas preguntas.']);
        }
        $result->update(['challenge_uuid' => $result->challenge_uuid ?? (string) Str::uuid(), 'challenge_name' => $data['name']]);

        return redirect()->route('account.attempt', $result->id)->with('status', 'Tu enlace está listo para compartir.');
    }

    public function show(string $challenge): View
    {
        $challenge = QuizAttempt::where('challenge_uuid', $challenge)->whereNotNull('question_snapshot')->firstOrFail();

        return view('quiz', ['challenge' => $challenge, 'available' => [$challenge->difficulty => $challenge->question_count], 'ready' => true, 'previewDrafts' => false, 'levels' => BibleQuiz::LEVELS, 'lengths' => BibleQuiz::LENGTHS]);
    }
}
