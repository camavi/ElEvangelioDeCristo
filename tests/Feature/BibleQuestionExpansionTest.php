<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BibleQuestionExpansionTest extends TestCase
{
    use RefreshDatabase;

    public function test_expansion_adds_276_distinct_sourced_questions_and_balances_all_eight_formats(): void
    {
        $quiz = app(BibleQuiz::class);
        $items = collect(json_decode(file_get_contents(resource_path('data/bible-questions-expansion.json')), true, flags: JSON_THROW_ON_ERROR));
        $previous = collect(json_decode(file_get_contents(resource_path('data/bible-questions.json')), true, flags: JSON_THROW_ON_ERROR))
            ->merge(json_decode(file_get_contents(resource_path('data/bible-questions-draft.json')), true, flags: JSON_THROW_ON_ERROR));
        $prompt = fn (array $item): string => $quiz->normalize(collect($item['bible_question_translations'])->firstWhere('lang', 'es')['prompt']);
        $this->assertCount(276, $items);
        $this->assertCount(276, $items->unique('ref'));
        $this->assertCount(276, $items->unique($prompt));
        $this->assertCount(500, $previous->merge($items)->unique($prompt));
        $this->assertEmpty($items->pluck('ref')->intersect($previous->pluck('ref')));
        $this->assertEmpty($items->map($prompt)->intersect($previous->map($prompt)));
        foreach (['who-am-i', 'chronology', 'who-said-it', 'complete-verse', 'matching', 'odd-one-out', 'where-event', 'multi-select'] as $format) {
            $questions = $items->filter(fn (array $item): bool => in_array($format, $item['bible_tags'], true));
            $this->assertCount(34, $questions, $format);
            foreach (['easy' => 9, 'medium' => 9, 'hard' => 8, 'ultra' => 8] as $level => $expected) {
                $this->assertCount($expected, $questions->where('bible_questions.difficulty', $level), $format.' '.$level);
            }
        }
        $this->assertCount(66, $items->flatMap(fn (array $item): array => array_column($item['editorial_review']['evidence'], 'book'))->unique());
        $multipleCounts = [];
        foreach ($items as $item) {
            $ref = $item['ref'];
            $review = $item['editorial_review'];
            $translation = $item['bible_question_translations'][0];
            $this->assertSame('approved', $item['review_status'], $ref);
            $this->assertSame(1, $item['bible_questions']['is_active'], $ref);
            $this->assertSame('Reina-Valera 1960', $review['edition'], $ref);
            $this->assertSame('2971788645a71610745f5f4f4efb37dca4a02e9a', $review['source_revision'], $ref);
            $this->assertStringContainsString('/'.$review['source_revision'].'/RVR1960-Spanish.json', $review['source_url'], $ref);
            $this->assertNotEmpty($review['evidence'], $ref);
            $this->assertNotEmpty($translation['message'], $ref);
            $this->assertNotEmpty($translation['hint'], $ref);
            $this->assertLessThanOrEqual(255, mb_strlen($item['bible_questions']['verses']), $ref);
            foreach ($review['evidence'] as $verse) {
                $this->assertGreaterThan(0, $verse['chapter'], $ref);
                $this->assertGreaterThan(0, $verse['verse'], $ref);
                $this->assertNotEmpty($verse['text'], $ref);
                $this->assertStringNotContainsString('\\w', $verse['text'], $ref);
            }
            $options = collect($item['bible_mcq_options']);
            $labels = $options->map(fn (array $option): string => $quiz->normalize($option['bible_mcq_option_translations'][0]['option_text']));
            $this->assertCount($options->count(), $labels->unique(), $ref);
            if (in_array('who-am-i', $item['bible_tags'], true)) {
                $this->assertCount(2, explode("\n", $translation['hint']), $ref);
            }
            if (in_array('complete-verse', $item['bible_tags'], true)) {
                $this->assertSame(1, substr_count($translation['prompt'], '____'), $ref);
                $this->assertStringNotContainsString('Reina-Valera 1960', $translation['prompt'], $ref);
                $word = $options->firstWhere('is_correct', 1)['bible_mcq_option_translations'][0]['option_text'];
                preg_match('/«([^»]+)»/u', $translation['prompt'], $quote);
                $completed = str_replace('____', $word, $quote[1]);
                $this->assertStringContainsString($completed, $translation['message'], $ref);
                $this->assertStringContainsString($quiz->normalize($completed), $quiz->normalize(implode(' ', array_column($review['evidence'], 'text'))), $ref);
            }
            if (in_array('who-said-it', $item['bible_tags'], true)) {
                preg_match('/«([^»]+)»/u', $translation['prompt'], $quote);
                $this->assertStringContainsString($quiz->normalize($quote[1]), $quiz->normalize(implode(' ', array_column($review['evidence'], 'text'))), $ref);
            }
            if ($item['bible_questions']['qtype'] === 'multi_select') {
                $multipleCounts[] = $options->where('is_correct', 1)->count();
            }
        }
        $this->assertGreaterThanOrEqual(10, count(array_filter($multipleCounts, fn (int $count): bool => $count === 2)));
        $this->assertGreaterThanOrEqual(10, count(array_filter($multipleCounts, fn (int $count): bool => $count === 3)));
    }

    public function test_import_reports_real_unique_totals_preserves_existing_ids_and_grades_the_whole_expansion(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $identifiers = BibleQuestion::pluck('id', 'ref')->all();
        $historical = $quiz->create('hard', 40);
        $publicBeforeImport = $quiz->state($historical);
        $this->artisan('bible:import')
            ->expectsOutputToContain('3188 question records stored')
            ->expectsOutputToContain('2000 unique playable questions across all levels.')
            ->expectsOutputToContain('easy: 354 · medium: 404 · hard: 627 · ultra: 627')
            ->assertSuccessful();
        $this->assertSame($identifiers, BibleQuestion::pluck('id', 'ref')->all());
        $this->assertSame($publicBeforeImport, $quiz->state($historical));
        $questions = BibleQuestion::where('ref', 'like', 'EXPAND_%')->with(['translations', 'options'])->get();
        $this->assertCount(276, $questions);
        foreach ($questions as $question) {
            $run = $quiz->challengeRun([$question->id => $question->toArray()], $question->difficulty);
            $public = $quiz->state($run)['question'];
            $this->assertArrayNotHasKey('accepted_answers', $public, $question->ref);
            $this->assertArrayNotHasKey('message', $public, $question->ref);
            foreach ($public['options'] as $option) {
                $this->assertArrayNotHasKey('is_correct', $option, $question->ref);
                $this->assertArrayNotHasKey('sort_order', $option, $question->ref);
            }
            if ($question->qtype === 'mcq') {
                foreach ($question->options as $option) {
                    $feedback = $quiz->answer($run, $question->id, $option->option_key)['answers'][$question->id];
                    $this->assertSame($option->is_correct, $feedback['correct'], $question->ref);
                    $this->assertSame($question->verses, $feedback['verses'], $question->ref);
                }
            } elseif ($question->qtype === 'multi_select') {
                $expected = $question->options->where('is_correct', true)->pluck('option_key')->all();
                $right = $quiz->answer($run, $question->id, json_encode(array_reverse($expected)))['answers'][$question->id];
                $wrong = $quiz->answer($run, $question->id, json_encode(array_slice($expected, 1)))['answers'][$question->id];
                $this->assertTrue($right['correct'], $question->ref);
                $this->assertFalse($wrong['correct'], $question->ref);
            } else {
                $expected = json_decode($question->accepted_answers[0]['answer'], true);
                $wrong = $question->qtype === 'ordering'
                    ? array_reverse($expected)
                    : array_combine(array_keys($expected), array_merge(array_slice(array_values($expected), 1), [array_values($expected)[0]]));
                $this->assertTrue($quiz->answer($run, $question->id, json_encode($expected))['answers'][$question->id]['correct'], $question->ref);
                $this->assertFalse($quiz->answer($run, $question->id, json_encode($wrong))['answers'][$question->id]['correct'], $question->ref);
            }
        }
        $this->app->detectEnvironment(fn (): string => 'local');
        $this->get(route('quiz.review'))->assertOk()->assertSee('EXPAND_WHOAMI_EASY_001')->assertSee('EXPAND_MULTI_ULTRA_008');
    }
}
