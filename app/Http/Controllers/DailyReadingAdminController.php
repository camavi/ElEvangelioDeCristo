<?php

namespace App\Http\Controllers;

use App\DailyReadings;
use App\Models\DailyReading;
use App\Models\DailyReadingSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DailyReadingAdminController extends Controller
{
    public function index(Request $request, DailyReadings $daily): View
    {
        $filters = $request->validate(['month' => ['nullable', 'integer', 'between:1,12'], 'status' => ['nullable', Rule::in(array_keys(DailyReading::STATUSES))], 'q' => ['nullable', 'string', 'max:120']]);
        $month = (int) ($filters['month'] ?? $daily->today()->month);
        $all = DailyReading::orderBy('month_day')->get(['id', 'month_day', 'title', 'theme', 'status', 'content_hash', 'approved_hash', 'approved_at']);
        $readings = $all->filter(fn (DailyReading $reading): bool => (int) substr($reading->month_day, 0, 2) === $month)
            ->when($filters['status'] ?? null, fn (Collection $items, string $status): Collection => $items->where('status', $status))
            ->when($filters['q'] ?? null, fn (Collection $items, string $query): Collection => $items->filter(fn (DailyReading $reading): bool => mb_stripos($reading->title.' '.$reading->theme, $query) !== false));
        $approved = $all->filter(fn (DailyReading $reading): bool => $reading->isApproved());

        return view('account.daily-readings', ['readings' => $readings, 'allReadings' => $all, 'approved' => $approved, 'month' => $month, 'filters' => $filters, 'settings' => $daily->settings(), 'months' => DailyReadings::MONTHS, 'themes' => DailyReadings::THEMES, 'statuses' => DailyReading::STATUSES, 'year' => $daily->today()->year]);
    }

    public function edit(DailyReading $reading, DailyReadings $daily): View
    {
        return view('account.daily-reading-edit', ['reading' => $reading, 'statuses' => DailyReading::STATUSES, 'previewDate' => $daily->today()->format('Y').'-'.$reading->month_day]);
    }

    public function update(Request $request, DailyReading $reading): RedirectResponse
    {
        $data = $request->validate([
            'content_hash' => ['required', 'string', 'size:64'],
            'title' => ['required', 'string', 'max:150'], 'theme' => ['required', 'string', 'max:100'],
            'verse_text' => ['required', 'string', 'max:2500'], 'reference' => ['required', 'string', 'max:180'],
            'translation' => ['required', 'string', 'max:100'], 'reflection' => ['required', 'string', 'max:6000'],
            'takeaway' => ['required', 'string', 'max:500'], 'status' => ['required', Rule::in(['draft', 'review'])],
        ]);
        DB::transaction(function () use ($request, $reading, $data): void {
            $current = DailyReading::whereKey($reading->id)->lockForUpdate()->firstOrFail();
            $this->assertCurrent($current, $data['content_hash']);
            $current->fill(collect($data)->only([...DailyReading::CONTENT_FIELDS, 'status'])->all());
            $this->validateReflection($current);
            $current->forceFill(['content_hash' => $current->contentHash(), 'approved_hash' => null, 'approved_at' => null, 'approved_by' => null, 'edited_by' => $request->user()->id])->save();
        });

        return redirect()->route('account.daily.edit', $reading)->with('status', 'Lectura guardada. Comprueba la vista previa antes de aprobarla.');
    }

    public function approve(Request $request, DailyReading $reading): RedirectResponse
    {
        $data = $request->validate(['content_hash' => ['required', 'string', 'size:64']]);
        DB::transaction(function () use ($request, $reading, $data): void {
            $current = DailyReading::whereKey($reading->id)->lockForUpdate()->firstOrFail();
            $this->assertCurrent($current, $data['content_hash']);
            $this->validateReflection($current);
            $current->forceFill(['status' => 'approved', 'approved_hash' => $current->content_hash, 'approved_at' => now(), 'approved_by' => $request->user()->id])->save();
        });

        return redirect()->route('account.daily.edit', $reading)->with('status', 'Lectura aprobada. La apertura de la sección se controla por separado en el calendario.');
    }

    public function settings(Request $request): RedirectResponse
    {
        $data = $request->validate(['is_public' => ['required', 'boolean'], 'fallback_reading_id' => ['nullable', 'integer', 'exists:eedc_daily_readings,id']]);
        DB::transaction(function () use ($request, $data): void {
            $settings = DailyReadingSetting::firstOrCreate(['id' => 1], ['is_public' => false]);
            $settings = DailyReadingSetting::whereKey(1)->lockForUpdate()->firstOrFail();
            $fallback = isset($data['fallback_reading_id']) ? DailyReading::approved()->whereKey($data['fallback_reading_id'])->first() : null;
            if ($data['is_public'] && ! $fallback) {
                throw ValidationException::withMessages(['fallback_reading_id' => 'Elige una lectura de reserva aprobada antes de abrir la sección.']);
            }
            $settings->update(['is_public' => (bool) $data['is_public'], 'fallback_reading_id' => $fallback?->id, 'updated_by' => $request->user()->id]);
        });

        return redirect()->route('account.daily')->with('status', $data['is_public'] ? 'La sección está abierta. Solo se mostrarán lecturas aprobadas.' : 'La sección vuelve a estar en modo privado.');
    }

    private function assertCurrent(DailyReading $reading, string $hash): void
    {
        if (! hash_equals($reading->content_hash, $hash)) {
            throw ValidationException::withMessages(['content_hash' => 'Esta lectura ha cambiado en otra pestaña. Recarga la página antes de continuar.']);
        }
    }

    private function validateReflection(DailyReading $reading): void
    {
        if ($reading->wordCount() < 150 || $reading->wordCount() > 220 || count($reading->paragraphs()) < 2 || count($reading->paragraphs()) > 3) {
            throw ValidationException::withMessages(['reflection' => 'La reflexión debe tener entre 150 y 220 palabras, repartidas en dos o tres párrafos.']);
        }
    }
}
