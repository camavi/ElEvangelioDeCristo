<?php

namespace App\Http\Controllers;

use App\BibleQuiz;
use App\ResultShare;
use Illuminate\Contracts\View\View;

class SharedResultController extends Controller
{
    public function show(ResultShare $sharing, string $mode, string $difficulty, int $score, int $total): View
    {
        abort_unless(in_array($total, BibleQuiz::LENGTHS, true) && $score >= 0 && $score <= $total && isset(BibleQuiz::LEVELS[$difficulty]), 404);

        $share = $sharing->forScore($mode, $difficulty, $score, $total);

        return view('shared-result', ['mode' => $mode, 'label' => $mode === 'batalla' ? 'Batalla Bíblica en Vivo' : 'Reto bíblico',
            'score' => $score, 'total' => $total, 'level' => BibleQuiz::LEVELS[$difficulty], 'canonical' => $share['url'],
            'share' => $share]);
    }
}
