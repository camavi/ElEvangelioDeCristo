<?php

namespace App;

use Illuminate\Support\Facades\URL;

class ResultShare
{
    /** @return array{url: string, text: string} */
    public function forScore(string $mode, string $difficulty, int $score, int $total): array
    {
        $label = $mode === 'batalla' ? 'Batalla Bíblica en Vivo' : 'Reto bíblico';
        $url = URL::signedRoute('result.shared', ['mode' => $mode, 'difficulty' => $difficulty, 'score' => $score, 'total' => $total]);

        return ['url' => $url, 'text' => '¡Conseguí '.$score.' de '.$total.' aciertos en '.$label.'! ¿Te animas a jugar?'];
    }
}
