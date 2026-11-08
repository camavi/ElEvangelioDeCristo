<?php

namespace App\Http\Controllers;

use App\DailyReadings;
use App\Models\DailyReading;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DailyReadingAudioController extends Controller
{
    public function show(string $day, DailyReadings $daily): BinaryFileResponse
    {
        $admin = Gate::allows('manage-daily-readings');
        $reading = $admin ? DailyReading::where('month_day', $day)->first() : $daily->publicReading();
        abort_unless($reading && $reading->month_day === $day && $reading->audioFile(), 404);

        return response()->file($reading->audioFile(), [
            'Content-Type' => 'audio/mpeg', 'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
