<?php

namespace App;

use Generator;
use RuntimeException;

class BibleQuestionCatalog
{
    public const FILES = ['bible-questions.json', 'bible-questions-draft.json', 'bible-questions-expansion.json', 'bible-questions-growth.json', 'bible-questions-final.json'];

    /** @return Generator<int, array<string, mixed>> */
    public function items(): Generator
    {
        $references = [];
        foreach (self::FILES as $file) {
            $count = 0;
            foreach ($this->readItems(resource_path('data/'.$file)) as $item) {
                $ref = $item['ref'] ?? '';
                if ($ref === '' || isset($references[$ref])) {
                    throw new RuntimeException('Missing or duplicate question reference: '.$ref);
                }
                $references[$ref] = true;
                $count++;
                yield $item;
            }
            if ($count === 0) {
                throw new RuntimeException('Question data is empty: '.$file);
            }
        }
    }

    /** @return Generator<int, array<string, mixed>> */
    public function readItems(string $path): Generator
    {
        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw new RuntimeException('Cannot read question data: '.$path);
        }
        $started = $complete = $inString = $escaped = $afterComma = false;
        $expectValue = true;
        $depth = 0;
        $buffer = '';
        try {
            while (! feof($stream)) {
                $chunk = fread($stream, 8192);
                if ($chunk === false) {
                    throw new RuntimeException('Cannot read question data: '.$path);
                }
                for ($index = 0, $length = strlen($chunk); $index < $length; $index++) {
                    $character = $chunk[$index];
                    if ($depth > 0) {
                        $buffer .= $character;
                        if ($inString) {
                            if ($escaped) {
                                $escaped = false;
                            } elseif ($character === '\\') {
                                $escaped = true;
                            } elseif ($character === '"') {
                                $inString = false;
                            }
                        } elseif ($character === '"') {
                            $inString = true;
                        } elseif ($character === '{' || $character === '[') {
                            $depth++;
                        } elseif ($character === '}' || $character === ']') {
                            $depth--;
                            if ($depth === 0) {
                                yield json_decode($buffer, true, flags: JSON_THROW_ON_ERROR);
                                $buffer = '';
                                $expectValue = $afterComma = false;
                            }
                        }

                        continue;
                    }
                    if (str_contains(" \t\r\n", $character)) {
                        continue;
                    }
                    if (! $started && $character === '[') {
                        $started = true;
                    } elseif (! $started || $complete) {
                        throw new RuntimeException('Invalid question array: '.$path);
                    } elseif ($expectValue && $character === '{') {
                        $buffer = '{';
                        $depth = 1;
                    } elseif (! $expectValue && $character === ',') {
                        $expectValue = $afterComma = true;
                    } elseif ($character === ']' && (! $expectValue || ! $afterComma)) {
                        $complete = true;
                    } else {
                        throw new RuntimeException('Invalid question array separator: '.$path);
                    }
                }
            }
            if (! $complete || $depth !== 0) {
                throw new RuntimeException('Incomplete question data: '.$path);
            }
        } finally {
            fclose($stream);
        }
    }
}
