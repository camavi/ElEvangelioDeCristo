<?php

namespace App\Console\Commands;

use App\Models\DailyReading;
use Database\Seeders\DailyReadingSeeder;
use Illuminate\Console\Command;

class ImportDailyReadings extends Command
{
    protected $signature = 'daily:import';

    protected $description = 'Prepare the 365 Spanish daily readings as private drafts without overwriting editorial changes';

    public function handle(DailyReadingSeeder $seeder): int
    {
        $seeder->run();
        $this->info(DailyReading::count().' daily readings available. Existing editorial changes and publication settings preserved.');
        $this->line('New readings are drafts. Approving a reading and opening the section are separate actions.');

        return self::SUCCESS;
    }
}
