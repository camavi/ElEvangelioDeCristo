<?php

namespace App\Console\Commands;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Console\Command;

class ImportBibleQuestions extends Command
{
    protected $signature = 'bible:import';

    protected $description = 'Import the bundled multilingual Bible questions without duplicating existing references';

    public function handle(BibleQuestionSeeder $seeder, BibleQuiz $quiz): int
    {
        $seeder->run();
        $this->info(BibleQuestion::count().' questions stored; translations and answer options preserved.');
        $this->line('Available unique questions: '.collect($quiz->availability())->map(fn (int $count, string $level): string => $level.': '.$count)->implode(' · '));
        $this->line('Pending editorial review: '.BibleQuestion::where('review_status', 'pending')->count());
        $this->warn('Repeated prompts are preserved in the database and excluded when selecting a quiz.');

        return self::SUCCESS;
    }
}
