<?php

namespace Tests\Feature;

use App\BibleQuiz;
use App\Models\BibleQuestion;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BibleQuestionGrowthTest extends TestCase
{
    use RefreshDatabase;

    public function test_second_batch_reaches_one_thousand_unique_questions_with_grounded_quotes_and_no_reused_verses(): void
    {
        $quiz = app(BibleQuiz::class);
        $rows = collect(json_decode(file_get_contents(resource_path('data/bible-questions-growth.json')), true, flags: JSON_THROW_ON_ERROR));
        $all = collect();
        foreach (['bible-questions.json', 'bible-questions-draft.json', 'bible-questions-expansion.json', 'bible-questions-growth.json'] as $file) {
            $all = $all->merge(json_decode(file_get_contents(resource_path('data/'.$file)), true, flags: JSON_THROW_ON_ERROR));
        }
        $this->assertCount(500, $rows);
        $this->assertCount(2188, $all->unique('ref'));
        $this->assertCount(1000, $all->unique(fn (array $row): string => $quiz->normalize(collect($row['bible_question_translations'])->firstWhere('lang', 'es')['prompt'])));
        foreach (['easy' => 75, 'medium' => 75, 'hard' => 175, 'ultra' => 175] as $level => $count) {
            $this->assertCount($count, $rows->where('bible_questions.difficulty', $level));
        }
        $this->assertCount(200, $rows->filter(fn (array $row): bool => in_array('complete-verse', $row['bible_tags'], true)));
        foreach (['matching', 'multi-select', 'odd-one-out'] as $format) {
            $this->assertCount(100, $rows->filter(fn (array $row): bool => in_array($format, $row['bible_tags'], true)));
        }
        $verses = [];
        foreach ($rows as $row) {
            $ref = $row['ref'];
            $review = $row['editorial_review'];
            $translation = $row['bible_question_translations'][0];
            $source = $quiz->normalize(implode(' ', array_column($review['evidence'], 'text')));
            $this->assertSame('approved', $row['review_status'], $ref);
            $this->assertSame('Reina-Valera 1960', $review['edition'], $ref);
            $this->assertStringContainsString('/2971788645a71610745f5f4f4efb37dca4a02e9a/RVR1960-Spanish.json', $review['source_url'], $ref);
            $this->assertStringNotContainsString('Reina-Valera', $translation['prompt'], $ref);
            $this->assertNotEmpty($translation['message'], $ref);
            $this->assertLessThanOrEqual(255, mb_strlen($row['bible_questions']['verses']), $ref);
            foreach (array_merge($review['evidence'], $review['distractor_evidence'] ?? []) as $verse) {
                $key = $verse['book'].':'.$verse['chapter'].':'.$verse['verse'];
                $this->assertArrayNotHasKey($key, $verses, $ref.' reused '.$key);
                $verses[$key] = true;
            }
            foreach ($review['included_fragments'] ?? [] as $fragment) {
                $this->assertStringContainsString($quiz->normalize($fragment), $source, $ref);
            }
            foreach ($review['distractor_evidence'] ?? [] as $distractor) {
                $fragment = $quiz->normalize($distractor['fragment']);
                $this->assertStringContainsString($fragment, $quiz->normalize($distractor['text']), $ref);
                $this->assertStringNotContainsString($fragment, $source, $ref);
            }
            $options = collect($row['bible_mcq_options']);
            $this->assertCount($options->count(), $options->map(fn (array $option): string => $quiz->normalize($option['bible_mcq_option_translations'][0]['option_text']))->unique(), $ref);
            if (in_array('complete-verse', $row['bible_tags'], true)) {
                $this->assertSame(1, substr_count($translation['prompt'], '____'), $ref);
                preg_match('/«(.+)»/u', $translation['prompt'], $quote);
                $this->assertSame($source, $quiz->normalize(str_replace('____', $review['missing_word'], $quote[1])), $ref);
                $this->assertSame($review['missing_word'], $options->firstWhere('is_correct', 1)['bible_mcq_option_translations'][0]['option_text'], $ref);
            } elseif (isset($row['bible_matching_answer'])) {
                $labels = $options->mapWithKeys(fn (array $option): array => [$option['option_key'] => $option['bible_mcq_option_translations'][0]['option_text']]);
                foreach ($row['bible_matching_answer'] as $left => $right) {
                    $verse = $quiz->normalize($labels[$left].' '.$labels[$right]);
                    $this->assertContains($verse, array_map(fn (array $evidence): string => $quiz->normalize($evidence['text']), $review['evidence']), $ref);
                }
            } else {
                $this->assertSame($row['bible_questions']['qtype'] === 'multi_select' ? count($review['included_fragments']) : 1, $options->where('is_correct', 1)->count(), $ref);
            }
        }
    }

    public function test_all_five_hundred_questions_work_with_frozen_runs_and_only_the_correct_answers_score(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $quiz = app(BibleQuiz::class);
        $questions = BibleQuestion::where('ref', 'like', 'GROW_%')->with(['translations', 'options'])->get();
        $this->assertCount(500, $questions);
        foreach ($questions as $question) {
            $run = $quiz->challengeRun([$question->id => $question->toArray()], $question->difficulty);
            $public = $quiz->state($run)['question'];
            $this->assertArrayNotHasKey('accepted_answers', $public, $question->ref);
            foreach ($public['options'] as $option) {
                $this->assertArrayNotHasKey('is_correct', $option, $question->ref);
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
        $this->assertSame(['easy' => 354, 'medium' => 404, 'hard' => 627, 'ultra' => 627], $quiz->availability());
    }
}
