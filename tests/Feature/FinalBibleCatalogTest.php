<?php

namespace Tests\Feature;

use App\BibleQuestionAudit;
use App\BibleQuestionCatalog;
use App\BibleQuestionReview;
use App\BibleQuiz;
use App\Models\BibleQuestion;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinalBibleCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_final_catalog_has_two_thousand_unique_questions_and_every_row_passes_the_ambiguity_audit(): void
    {
        $quiz = app(BibleQuiz::class);
        $audit = app(BibleQuestionAudit::class);
        $prompts = $levels = $formats = $books = [];
        $records = $new = 0;
        $previousPassages = [];
        foreach (app(BibleQuestionCatalog::class)->items() as $item) {
            $records++;
            $this->assertSame([], $audit->issues($item), $item['ref']);
            $translation = collect($item['bible_question_translations'])->firstWhere('lang', 'es');
            $key = $quiz->normalize($translation['prompt']);
            $prompts[$key] = true;
            if (! str_starts_with($item['ref'], 'FINAL_')) {
                foreach ((str_starts_with($item['ref'], 'EXPAND_') || str_starts_with($item['ref'], 'GROW_') ? $item['editorial_review']['evidence'] ?? [] : []) as $verse) {
                    $previousPassages[$verse['book'].':'.$verse['chapter'].':'.$verse['verse']] = true;
                }

                continue;
            }
            $new++;
            $level = $item['bible_questions']['difficulty'];
            $levels[$level] = ($levels[$level] ?? 0) + 1;
            $format = explode('_', $item['ref'])[1];
            $formats[$format] = ($formats[$format] ?? 0) + 1;
            $review = $item['editorial_review'];
            $this->assertSame('2026-11-05', $review['reviewed_on']);
            $this->assertSame('2971788645a71610745f5f4f4efb37dca4a02e9a', $review['source_revision']);
            $this->assertStringContainsString('/'.$review['source_revision'].'/RVR1960-Spanish.json', $review['source_url']);
            $this->assertNotEmpty($translation['message']);
            $this->assertNotEmpty($translation['hint']);
            $this->assertStringNotContainsString('Reina-Valera', $translation['prompt']);
            foreach (array_merge($review['evidence'], $review['distractor_evidence'] ?? []) as $verse) {
                $books[$verse['book']] = true;
                $this->assertNotEmpty($verse['text']);
                $this->assertStringNotContainsString('\\w', $verse['text']);
                $this->assertSame(substr_count($verse['text'], '¿'), substr_count($verse['text'], '?'), $item['ref']);
                if ($format !== 'FACT') {
                    $passage = $verse['book'].':'.$verse['chapter'].':'.$verse['verse'];
                    $this->assertArrayNotHasKey($passage, $previousPassages, $item['ref'].' reuses '.$passage);
                    $previousPassages[$passage] = true;
                }
            }
            if ($format === 'FACT') {
                $this->assertStringContainsString($quiz->normalize($review['answer_anchor']), $quiz->normalize(implode(' ', array_column($review['evidence'], 'text'))));
            }
        }
        $this->assertSame(3188, $records);
        $this->assertSame(1000, $new);
        $this->assertCount(2000, $prompts);
        $this->assertCount(66, $books);
        $this->assertSame(['easy' => 150, 'medium' => 200, 'hard' => 325, 'ultra' => 325], $levels);
        $this->assertSame(100, $formats['FACT']);
        $this->assertSame(300, $formats['VERSE']);
        foreach (['MATCH', 'MULTI', 'ODD'] as $format) {
            $this->assertSame(200, $formats[$format]);
        }
        $this->artisan('bible:audit')->expectsOutputToContain('3188 records checked; 2000 distinct Spanish questions.')->assertSuccessful();
    }

    public function test_audit_detects_wrong_flags_duplicate_answers_wrong_quotes_and_ambiguous_pairings(): void
    {
        $audit = app(BibleQuestionAudit::class);
        $fixtures = [];
        foreach (app(BibleQuestionCatalog::class)->items() as $item) {
            if (! str_starts_with($item['ref'], 'FINAL_')) {
                continue;
            }
            $format = explode('_', $item['ref'])[1];
            $fixtures[$format] ??= $item;
            if (count($fixtures) === 5) {
                break;
            }
        }
        $items = collect($fixtures);
        $multi = $items->firstWhere('bible_questions.qtype', 'multi_select');
        $multi['bible_mcq_options'][0]['is_correct'] = ! $multi['bible_mcq_options'][0]['is_correct'];
        $this->assertContains('Answer flag disagrees with the passage membership criterion.', $audit->issues($multi));
        $duplicate = $items->firstWhere('bible_questions.qtype', 'mcq');
        $duplicate['bible_mcq_options'][1]['bible_mcq_option_translations'] = $duplicate['bible_mcq_options'][0]['bible_mcq_option_translations'];
        $this->assertContains('Empty or duplicate answer options.', $audit->issues($duplicate));
        $verse = $items->first(fn (array $item): bool => in_array('complete-verse', $item['bible_tags'], true));
        $verse['bible_mcq_options'][0]['bible_mcq_option_translations'][0]['option_text'] = 'PALABRAINVENTADA';
        $this->assertContains('Completed quotation is absent from its evidence.', $audit->issues($verse));
        $pairing = $items->firstWhere('bible_questions.qtype', 'matching');
        $keys = array_keys($pairing['bible_matching_answer']);
        $pairing['bible_matching_answer'][$keys[1]] = $pairing['bible_matching_answer'][$keys[0]];
        $this->assertContains('Pairing must contain four distinct bijective pairs.', $audit->issues($pairing));
    }

    public function test_every_new_question_grades_on_the_server_and_import_keeps_the_admin_check_and_old_snapshot(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $this->assertSame(['easy' => 354, 'medium' => 404, 'hard' => 627, 'ultra' => 627], $quiz->availability());
        $questions = BibleQuestion::where('ref', 'like', 'FINAL_%')->with(['translations', 'options'])->lazyById(50);
        $count = 0;
        foreach ($questions as $question) {
            $count++;
            $this->assertSame($question->editorial_content_hash, app(BibleQuestionReview::class)->contentHash($question), $question->ref);
            $run = $quiz->challengeRun([$question->id => $question->toArray()], $question->difficulty);
            $public = $quiz->state($run)['question'];
            $this->assertArrayNotHasKey('accepted_answers', $public);
            $this->assertArrayNotHasKey('message', $public);
            foreach ($public['options'] as $option) {
                $this->assertArrayNotHasKey('is_correct', $option);
            }
            if ($question->qtype === 'mcq') {
                foreach ($question->options as $option) {
                    $this->assertSame($option->is_correct, $quiz->answer($run, $question->id, $option->option_key)['answers'][$question->id]['correct'], $question->ref);
                }
            } elseif ($question->qtype === 'matching') {
                $expected = json_decode($question->accepted_answers[0]['answer'], true);
                $wrong = array_combine(array_keys($expected), array_reverse(array_values($expected)));
                $this->assertTrue($quiz->answer($run, $question->id, json_encode($expected))['answers'][$question->id]['correct'], $question->ref);
                $this->assertFalse($quiz->answer($run, $question->id, json_encode($wrong))['answers'][$question->id]['correct'], $question->ref);
            } else {
                $keys = $question->options->pluck('option_key')->all();
                $expected = $question->options->where('is_correct', true)->pluck('option_key')->all();
                foreach (range(1, 15) as $mask) {
                    $chosen = array_values(array_filter($keys, fn (string $key, int $index): bool => (bool) ($mask & (1 << $index)), ARRAY_FILTER_USE_BOTH));
                    $this->assertSame($chosen === $expected, $quiz->answer($run, $question->id, json_encode(array_reverse($chosen)))['answers'][$question->id]['correct'], $question->ref);
                }
            }
        }
        $this->assertSame(1000, $count);
        $question = BibleQuestion::where('ref', 'FINAL_FACT_EASY_001')->with(['translations', 'options'])->firstOrFail();
        $run = $quiz->challengeRun([$question->id => $question->toArray()], 'easy');
        $public = $quiz->state($run);
        $question->forceFill(['editorial_checked_hash' => $question->editorial_content_hash, 'editorial_checked_at' => now()])->save();
        $this->seed(BibleQuestionSeeder::class);
        $this->assertTrue($question->fresh()->isEditoriallyChecked());
        $this->assertSame($public, $quiz->state($run));
        $this->assertDatabaseCount('bible_questions', 3188);
    }
}
