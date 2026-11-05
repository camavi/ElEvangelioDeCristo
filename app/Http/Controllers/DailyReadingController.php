<?php

namespace App\Http\Controllers;

use App\DailyReadings;
use App\Models\DailyReading;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class DailyReadingController extends Controller
{
    public function show(Request $request, DailyReadings $daily): Response
    {
        $admin = Gate::allows('manage-daily-readings');
        $settings = $daily->settings();
        abort_unless($admin || $settings?->is_public, 404);
        $date = $daily->today();
        if ($admin && $request->filled('date')) {
            $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $data['date'], DailyReadings::TIMEZONE);
        }
        $key = $daily->dayKey($date);
        $reading = $admin
            ? DailyReading::where('month_day', $key)->first()
            : $daily->publicReading();
        abort_unless($reading, 404);

        return response()->view('daily-reading', [
            'reading' => $reading, 'date' => $date, 'privatePreview' => $admin,
            'isPublic' => (bool) $settings?->is_public,
            'isFallback' => $reading->month_day !== $key,
            'isLeapDay' => $date->format('m-d') === '02-29',
            'months' => DailyReadings::MONTHS,
        ])->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', $admin ? 'noindex, nofollow' : 'index, follow')
            ->header('Referrer-Policy', $admin ? 'no-referrer' : 'strict-origin-when-cross-origin');
    }
}
