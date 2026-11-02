<?php

namespace App;

use App\Models\BibleQuestion;
use App\Models\BibleQuestionOption;
use Illuminate\Support\Arr;

class BibleQuestionReview
{
    public function contentHash(BibleQuestion $question): string
    {
        $question->loadMissing(['translations', 'options']);
        $translation = $question->translations->firstWhere('lang', 'es');

        return $this->hash([
            'type' => $question->qtype,
            'verses' => $question->verses,
            'translation' => $translation ? $translation->only(['title', 'prompt', 'answer_text', 'message', 'hint']) : [],
            'options' => $question->options->map(fn (BibleQuestionOption $option): array => ['key' => $option->option_key, 'correct' => (bool) $option->is_correct, 'order' => (int) $option->sort_order, 'text' => $option->translations['es'] ?? ''])->all(),
            'accepted' => $question->accepted_answers ?? [],
            'true' => $question->is_true,
            'tags' => $question->tags ?? [],
        ]);
    }

    public function importHash(array $item): string
    {
        $type = $item['bible_questions']['qtype'];
        $translation = collect($item['bible_question_translations'])->firstWhere('lang', 'es') ?? [];

        return $this->hash([
            'type' => $type,
            'verses' => $item['bible_questions']['verses'],
            'translation' => Arr::only($translation, ['title', 'prompt', 'answer_text', 'message', 'hint']),
            'options' => collect($item['bible_mcq_options'] ?? [])->map(fn (array $option): array => ['key' => $option['option_key'], 'correct' => (bool) $option['is_correct'], 'order' => (int) $option['sort_order'], 'text' => collect($option['bible_mcq_option_translations'])->firstWhere('lang', 'es')['option_text'] ?? ''])->all(),
            'accepted' => match ($type) {
                'ordering' => [['answer' => json_encode($item['bible_ordering_answer'], JSON_THROW_ON_ERROR), 'is_primary' => 1]],
                'matching' => [['answer' => json_encode($item['bible_matching_answer'], JSON_THROW_ON_ERROR), 'is_primary' => 1]],
                default => $item['bible_free_answers'] ?? [],
            },
            'true' => isset($item['bible_true_false_answers']['is_true']) ? (bool) $item['bible_true_false_answers']['is_true'] : null,
            'tags' => $item['bible_tags'] ?? [],
        ]);
    }

    private function hash(array $payload): string
    {
        $payload['translation'] = array_map(fn (string $key): mixed => $payload['translation'][$key] ?? null, ['title', 'prompt', 'answer_text', 'message', 'hint']);
        usort($payload['options'], fn (array $left, array $right): int => [$left['order'], $left['key']] <=> [$right['order'], $right['key']]);
        sort($payload['tags']);

        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    }
}
