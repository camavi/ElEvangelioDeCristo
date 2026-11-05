<?php

namespace App\Console\Commands;

use App\BibleQuestionAudit;
use App\BibleQuestionCatalog;
use App\BibleQuiz;
use Illuminate\Console\Command;

class AuditBibleQuestions extends Command
{
    protected $signature = 'bible:audit';

    protected $description = 'Check catalog answer uniqueness, literal quotations, source fragments and pairing consistency';

    public function handle(BibleQuestionCatalog $catalog, BibleQuestionAudit $audit, BibleQuiz $quiz): int
    {
        $prompts = [];
        $records = $failures = 0;
        foreach ($catalog->items() as $item) {
            $records++;
            $translation = collect($item['bible_question_translations'])->firstWhere('lang', 'es');
            if ($translation) {
                $prompts[$quiz->normalize($translation['prompt'])] = true;
            }
            foreach ($audit->issues($item) as $issue) {
                $this->error($item['ref'].': '.$issue);
                $failures++;
            }
        }
        $this->info($records.' records checked; '.count($prompts).' distinct Spanish questions.');
        if ($failures) {
            $this->error($failures.' catalog issues found.');

            return self::FAILURE;
        }
        $this->info('No structural or source-fragment ambiguities detected.');
        $this->line('This audit does not replace personal editorial review of meaning and difficulty.');

        return self::SUCCESS;
    }
}
