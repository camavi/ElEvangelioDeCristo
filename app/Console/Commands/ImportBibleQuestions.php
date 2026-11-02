<?php

namespace App\Console\Commands;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class ImportBibleQuestions extends Command
{
    protected $signature = 'bible:import';

    protected $description = 'Import the bundled multilingual Bible questions without duplicating existing references';

    public function handle(BibleQuestionSeeder $seeder, BibleQuiz $quiz): int
    {
        $seeder->run();
        $this->info(BibleQuestion::count().' question records stored; translations and answer options preserved.');
        $questions = collect(array_keys(BibleQuiz::LEVELS))->mapWithKeys(fn (string $level): array => [$level => $quiz->questions($level)]);
        $uniqueCount = $questions->flatten(1)->unique(fn (BibleQuestion $question): string => $quiz->normalize($question->translations->firstWhere('lang', 'es')->prompt))->count();
        $this->info($uniqueCount.' unique playable questions across all levels.');
        $this->line('Available unique questions: '.$questions->map(fn (Collection $pool, string $level): string => $level.': '.$pool->count())->implode(' · '));
        $this->line('Level totals can include the same question in more than one difficulty.');
        $this->line('Pending editorial review: '.BibleQuestion::where('review_status', 'pending')->count());
        $this->warn('Repeated prompts are preserved in the database and excluded when selecting a quiz.');

        return self::SUCCESS;
    }
}
