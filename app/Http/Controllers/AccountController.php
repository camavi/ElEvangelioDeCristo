<?php

namespace App\Http\Controllers;

use App\AccountPasswordRules;
use App\BibleQuiz;
use App\QuizLearning;
use App\SavedContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function show(Request $request, SavedContent $content): View
    {
        $user = $request->user();
        $totals = $user->quizAttempts()->selectRaw('COUNT(*) as attempts, COALESCE(SUM(question_count), 0) as questions, COALESCE(SUM(score), 0) as correct, MAX(score * 100.0 / question_count) as best')->first();
        $stats = [
            'attempts' => (int) $totals->attempts,
            'questions' => (int) $totals->questions,
            'accuracy' => $totals->questions > 0 ? (int) round($totals->correct / $totals->questions * 100) : null,
            'best' => $totals->best !== null ? (int) round($totals->best) : null,
            'saved' => $user->savedResources()->count(),
        ];
        $perLevel = $user->quizAttempts()->selectRaw('difficulty, COUNT(*) as attempts, SUM(question_count) as questions, SUM(score) as correct')->groupBy('difficulty')->get()->keyBy('difficulty');
        $recent = $user->quizAttempts()->orderByDesc('completed_at')->orderByDesc('id')->limit(5)->get();
        $saved = $user->savedResources()->latest('id')->limit(4)->get()->map(fn ($item): array => ['saved' => $item, 'content' => $content->resolve($item->resource_type, $item->resource_key)]);

        $learning = app(QuizLearning::class)->progress($user);

        return view('account.dashboard', ['stats' => $stats, 'perLevel' => $perLevel, 'recent' => $recent, 'saved' => $saved, 'levels' => BibleQuiz::LEVELS, 'learning' => $learning, 'formats' => QuizLearning::FORMATS]);
    }

    public function profile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['sometimes', 'string', Rule::in([$user->email])],
        ], ['email.in' => 'El correo electrónico de la cuenta no se puede modificar.']);
        $user->update(['name' => $data['name']]);

        return back()->with('status', 'Tus datos se han actualizado.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('passwordChange', ['current_password' => ['required', 'string', 'current_password:web'], 'password' => ['required', 'confirmed', 'different:current_password', ...AccountPasswordRules::rules()]]);
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();

        return back()->with('status', 'Tu contraseña se ha actualizado. Las otras sesiones deberán iniciar sesión de nuevo.');
    }
}
