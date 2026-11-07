<?php

namespace Tests\Feature;

use App\BibleQuestionAudit;
use App\BibleQuestionCatalog;
use App\BibleQuiz;
use Tests\TestCase;

class BibleQuestionEditionTest extends TestCase
{
    public function test_every_question_declares_rvr1960_and_its_literal_exercises_match_the_source(): void
    {
        $audit = app(BibleQuestionAudit::class);
        $quiz = app(BibleQuiz::class);
        $count = 0;
        foreach (app(BibleQuestionCatalog::class)->items() as $item) {
            $count++;
            $review = $item['editorial_review'];
            $this->assertSame('Reina-Valera 1960', $review['edition'], $item['ref']);
            $this->assertStringContainsString('/'.$review['source_revision'].'/RVR1960-Spanish.json', $review['source_url']);
            $this->assertNotEmpty($review['evidence'], $item['ref']);
            $this->assertSame([], $audit->issues($item), $item['ref']);
            $translation = collect($item['bible_question_translations'])->firstWhere('lang', 'es');
            $source = $quiz->normalize(implode(' ', array_column($review['evidence'], 'text')));
            if (in_array('who-said-it', $item['bible_tags'] ?? [], true)) {
                preg_match_all('/«([^»]+)»/u', $translation['prompt'], $quotes);
                foreach ($quotes[1] as $quote) {
                    $this->assertStringContainsString($quiz->normalize($quote), $source, $item['ref']);
                    $this->assertDoesNotMatchRegularExpression('/\b[áó]\b/u', $quote, $item['ref']);
                }
            }
            if ($item['ref'] === 'VERSE_EASY_002') {
                $this->assertStringContainsString('En el principio creó Dios', $translation['prompt']);
            }
            if ($item['ref'] === 'DETAIL_HARD_003') {
                $this->assertSame('Jonás 1:17', $item['bible_questions']['verses']);
                $this->assertStringContainsString('gran pez', $source);
            }
            $updatedNames = ['EXPAND_WHOAMI_EASY_007' => 'María', 'EXPAND_WHOAMI_HARD_004' => 'Obed', 'EXPAND_WHERE_ULTRA_004' => 'En Hores, en el desierto de Zif', 'EXPAND_WHERE_ULTRA_005' => 'la fuente de Rogel'];
            if (isset($updatedNames[$item['ref']])) {
                $this->assertSame($updatedNames[$item['ref']], $translation['answer_text']);
            }
            if ($item['ref'] === 'FINAL_FACT_EASY_010') {
                $correct = collect($item['bible_mcq_options'])->firstWhere('is_correct', 1);
                $this->assertSame('Bronce', $correct['bible_mcq_option_translations'][0]['option_text']);
            }
        }
        $this->assertSame(3188, $count);
    }
}
