<?php

namespace App;

class BibleQuestionAudit
{
    public function __construct(private BibleQuiz $quiz) {}

    /** @return list<string> */
    public function issues(array $item): array
    {
        $issues = [];
        $translation = collect($item['bible_question_translations'])->firstWhere('lang', 'es');
        if (! $translation) {
            return ['Missing Spanish question.'];
        }
        $type = $item['bible_questions']['qtype'];
        $tags = $item['bible_tags'] ?? [];
        $options = collect($item['bible_mcq_options'] ?? []);
        $labels = $options->mapWithKeys(fn (array $option): array => [$option['option_key'] => collect($option['bible_mcq_option_translations'])->firstWhere('lang', 'es')['option_text'] ?? '']);
        $normalized = $labels->map($this->quiz->normalize(...));
        if ($normalized->contains('') || $normalized->unique()->count() !== $normalized->count()) {
            $issues[] = 'Empty or duplicate answer options.';
        }
        $correct = $options->where('is_correct', 1);
        if ($type === 'mcq' && $correct->count() !== 1) {
            $issues[] = 'Single-choice question must have exactly one correct answer.';
        }
        if ($type === 'multi_select' && ($correct->count() < 2 || $correct->count() >= $options->count())) {
            $issues[] = 'Multiple selection needs two or more correct options and a distractor.';
        }
        $review = $item['editorial_review'] ?? [];
        $evidence = $review['evidence'] ?? [];
        $source = $this->quiz->normalize(implode(' ', array_column($evidence, 'text')));
        if (in_array('complete-verse', $tags, true)) {
            if (substr_count($translation['prompt'], '____') !== 1 || ! str_contains($translation['prompt'], 'literal') && ! str_contains($translation['prompt'], 'Reproduce las palabras')) {
                $issues[] = 'Completion must specify literal wording and a single blank.';
            }
            preg_match('/«(.+)»/us', $translation['prompt'], $quote);
            if (! isset($quote[1])) {
                $issues[] = 'Missing quoted fragment.';
            } elseif ($source !== '' && $correct->count() === 1) {
                $word = $labels[$correct->first()['option_key']];
                $completed = $this->quiz->normalize(str_replace('____', $word, $quote[1]));
                if (! str_contains($source, $completed)) {
                    $issues[] = 'Completed quotation is absent from its evidence.';
                }
            }
        }
        foreach ($review['included_fragments'] ?? [] as $fragment) {
            if ($source === '' || ! str_contains($source, $this->quiz->normalize($fragment))) {
                $issues[] = 'A correct fragment is absent from its evidence.';
            }
        }
        if (isset($review['included_fragments'], $review['distractor_evidence'])) {
            $included = array_map($this->quiz->normalize(...), $review['included_fragments']);
            $distractors = array_map($this->quiz->normalize(...), array_column($review['distractor_evidence'], 'fragment'));
            foreach ($options as $option) {
                $label = $normalized[$option['option_key']];
                $belongs = in_array($label, $included, true);
                $outside = in_array($label, $distractors, true);
                $expected = in_array('odd-one-out', $tags, true) ? $outside : $belongs;
                if ($belongs === $outside || (bool) $option['is_correct'] !== $expected) {
                    $issues[] = 'Answer flag disagrees with the passage membership criterion.';
                }
            }
        }
        foreach ($review['distractor_evidence'] ?? [] as $distractor) {
            $fragment = $this->quiz->normalize($distractor['fragment']);
            if (str_contains($source, $fragment) || ! str_contains($this->quiz->normalize($distractor['text']), $fragment)) {
                $issues[] = 'Distractor is present in the target or absent from its attributed source.';
            }
        }
        if ($type === 'matching') {
            $pairs = $item['bible_matching_answer'] ?? [];
            $left = $labels->keys()->filter(fn (string $key): bool => str_starts_with($key, 'l'))->all();
            $right = $labels->keys()->filter(fn (string $key): bool => str_starts_with($key, 'r'))->all();
            if (count($pairs) !== 4 || count($left) !== 4 || count($right) !== 4 || array_diff($left, array_keys($pairs)) !== [] || array_diff($right, array_values($pairs)) !== [] || count(array_unique($pairs)) !== 4) {
                $issues[] = 'Pairing must contain four distinct bijective pairs.';
            } elseif (isset($review['pairs'])) {
                $verses = array_map($this->quiz->normalize(...), array_column($evidence, 'text'));
                foreach ($pairs as $from => $to) {
                    if (! in_array($this->quiz->normalize($labels[$from].' '.$labels[$to]), $verses, true)) {
                        $issues[] = 'Pair does not reconstruct an evidence verse.';
                    }
                    foreach ($right as $other) {
                        if ($other !== $to && in_array($this->quiz->normalize($labels[$from].' '.$labels[$other]), $verses, true)) {
                            $issues[] = 'More than one valid continuation.';
                        }
                    }
                }
            }
        }
        if ($type === 'ordering') {
            $expected = $item['bible_ordering_answer'] ?? [];
            if (count($expected) !== $labels->count() || count(array_unique($expected)) !== count($expected) || array_diff($labels->keys()->all(), $expected) !== []) {
                $issues[] = 'Sequence must include every event exactly once.';
            }
        }

        return array_values(array_unique($issues));
    }
}
