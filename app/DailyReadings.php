<?php

namespace App;

use App\Models\DailyReading;
use App\Models\DailyReadingSetting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;

class DailyReadings
{
    public const TIMEZONE = 'Europe/Rome';

    public const MONTHS = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    public const THEMES = [1 => 'Gracia y nuevos comienzos', 2 => 'El amor que se hace cercano', 3 => 'Fe en el camino', 4 => 'Orar y escuchar', 5 => 'Perdonar y reconciliar', 6 => 'La paz de Cristo', 7 => 'Esperanza en la dificultad', 8 => 'Descansar y confiar', 9 => 'Sabiduría para vivir', 10 => 'Servir y compartir', 11 => 'Gratitud en lo cotidiano', 12 => 'Jesucristo, nuestra luz'];

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }

    public function settings(): ?DailyReadingSetting
    {
        return Schema::hasTable('eedc_daily_reading_settings') ? DailyReadingSetting::find(1) : null;
    }

    public function publicReading(): ?DailyReading
    {
        $settings = $this->settings();
        if (! $settings?->is_public) {
            return null;
        }
        $key = $this->dayKey($this->today());

        return DailyReading::approved()->where('month_day', $key)->first()
            ?? DailyReading::approved()->whereKey($settings->fallback_reading_id)->first();
    }

    public function dayKey(CarbonImmutable $date): string
    {
        return $date->format('m-d') === '02-29' ? '02-28' : $date->format('m-d');
    }
}
