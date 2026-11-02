<?php

namespace Database\Seeders;

use App\BibleQuestionReview;
use App\Models\BibleQuestion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;

class BibleQuestionSeeder extends Seeder
{
    public function run(): void
    {
        $items = json_decode(file_get_contents(resource_path('data/bible-questions.json')), true, flags: JSON_THROW_ON_ERROR);
        $drafts = json_decode(file_get_contents(resource_path('data/bible-questions-draft.json')), true, flags: JSON_THROW_ON_ERROR);
        $expansion = json_decode(file_get_contents(resource_path('data/bible-questions-expansion.json')), true, flags: JSON_THROW_ON_ERROR);
        $growth = json_decode(file_get_contents(resource_path('data/bible-questions-growth.json')), true, flags: JSON_THROW_ON_ERROR);
        $items = array_merge($items, $drafts, $expansion, $growth);
        if (! is_array($items) || $items === [] || count($items) !== count(array_unique(array_column($items, 'ref')))) {
            throw new RuntimeException('Question data is empty or has duplicate references.');
        }
        DB::transaction(function () use ($items): void {
            foreach ($items as $item) {
                Validator::make($item, [
                    'ref' => ['required', 'string', 'max:80'],
                    'review_status' => ['sometimes', Rule::in(['pending', 'approved'])],
                    'bible_questions.qtype' => ['required', Rule::in(['free', 'true_false', 'mcq', 'ordering', 'matching', 'multi_select'])],
                    'bible_questions.difficulty' => ['required', Rule::in(['easy', 'medium', 'hard', 'ultra'])],
                    'bible_questions.category' => ['required', 'string', 'max:80'],
                    'bible_questions.testament' => ['required', Rule::in(['OT', 'NT'])],
                    'bible_questions.verses' => ['required', 'string', 'max:255'],
                    'bible_question_translations' => ['required', 'array', 'min:1'],
                    'bible_question_translations.*.lang' => ['required', 'string', 'max:5', 'distinct'],
                    'bible_question_translations.*.title' => ['required', 'string', 'max:255'],
                    'bible_question_translations.*.prompt' => ['required', 'string'],
                ])->validate();
                $data = $item['bible_questions'];
                if ($data['qtype'] === 'mcq' && (count($item['bible_mcq_options'] ?? []) < 2 || count(array_filter($item['bible_mcq_options'], fn (array $option): bool => (bool) $option['is_correct'])) !== 1)) {
                    throw new RuntimeException('Invalid multiple-choice answers: '.$item['ref']);
                }
                if ($data['qtype'] === 'multi_select') {
                    $options = $item['bible_mcq_options'] ?? [];
                    $correct = count(array_filter($options, fn (array $option): bool => (bool) $option['is_correct']));
                    if (count($options) < 3 || count($options) > 8 || $correct < 2 || $correct >= count($options) || count(array_unique(array_column($options, 'option_key'))) !== count($options)) {
                        throw new RuntimeException('Invalid multiple-selection answers: '.$item['ref']);
                    }
                }
                if ($data['qtype'] === 'ordering') {
                    $keys = array_column($item['bible_mcq_options'] ?? [], 'option_key');
                    $sequence = $item['bible_ordering_answer'] ?? [];
                    if (count($keys) < 2 || count($keys) > 8 || count($keys) !== count(array_unique($keys)) || count($sequence) !== count($keys) || array_diff($keys, $sequence) !== [] || count(array_unique($sequence)) !== count($sequence)) {
                        throw new RuntimeException('Invalid ordering sequence: '.$item['ref']);
                    }
                }
                if ($data['qtype'] === 'matching') {
                    $keys = array_column($item['bible_mcq_options'] ?? [], 'option_key');
                    $pairs = $item['bible_matching_answer'] ?? [];
                    $left = array_filter($keys, fn (string $key): bool => str_starts_with($key, 'l'));
                    $right = array_filter($keys, fn (string $key): bool => str_starts_with($key, 'r'));
                    if (count($left) !== 4 || count($right) !== 4 || count($pairs) !== 4 || count($keys) !== 8 || count(array_unique($keys)) !== 8 || array_diff($left, array_keys($pairs)) !== [] || array_diff($right, array_values($pairs)) !== [] || count(array_unique($pairs)) !== 4) {
                        throw new RuntimeException('Invalid matching pairs: '.$item['ref']);
                    }
                }
                if ($data['qtype'] === 'free' && empty($item['bible_free_answers'])) {
                    throw new RuntimeException('Missing accepted answers: '.$item['ref']);
                }
                if ($data['qtype'] === 'true_false' && ! isset($item['bible_true_false_answers']['is_true'])) {
                    throw new RuntimeException('Missing true/false answer: '.$item['ref']);
                }
                $question = BibleQuestion::updateOrCreate(['ref' => $item['ref']], [
                    'qtype' => $data['qtype'], 'difficulty' => $data['difficulty'],
                    'category' => $data['category'], 'testament' => $data['testament'],
                    'verses' => $data['verses'], 'explanation_key' => $data['explanation_key'] ?? null,
                    'is_active' => $data['is_active'] ?? true,
                    'review_status' => $item['review_status'] ?? 'approved',
                    'is_true' => $item['bible_true_false_answers']['is_true'] ?? null,
                    'accepted_answers' => match ($data['qtype']) {
                        'ordering' => [['answer' => json_encode($item['bible_ordering_answer'], JSON_THROW_ON_ERROR), 'is_primary' => 1]],
                        'matching' => [['answer' => json_encode($item['bible_matching_answer'], JSON_THROW_ON_ERROR), 'is_primary' => 1]],
                        default => $item['bible_free_answers'] ?? [],
                    },
                    'tags' => array_values(array_unique($item['bible_tags'] ?? [])),
                    'editorial_content_hash' => app(BibleQuestionReview::class)->importHash($item),
                ]);
                foreach ($item['bible_question_translations'] as $translation) {
                    $question->translations()->updateOrCreate(['lang' => $translation['lang']], collect($translation)->only(['title', 'prompt', 'answer_text', 'message', 'hint'])->all());
                }
                $question->translations()->whereNotIn('lang', array_column($item['bible_question_translations'], 'lang'))->delete();
                $options = $item['bible_mcq_options'] ?? [];
                foreach ($options as $option) {
                    $question->options()->updateOrCreate(['option_key' => $option['option_key']], [
                        'is_correct' => $option['is_correct'], 'sort_order' => $option['sort_order'],
                        'translations' => array_column($option['bible_mcq_option_translations'], 'option_text', 'lang'),
                    ]);
                }
                $question->options()->whereNotIn('option_key', array_column($options, 'option_key'))->delete();
            }
        });
    }
}
