<?php

namespace Tests\Unit;

use App\BibleQuestionCatalog;
use JsonException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class BibleQuestionCatalogTest extends TestCase
{
    private function read(string $json): array
    {
        $path = tempnam(sys_get_temp_dir(), 'eedc-catalog-');
        file_put_contents($path, $json);
        try {
            return iterator_to_array((new BibleQuestionCatalog)->readItems($path));
        } finally {
            unlink($path);
        }
    }

    public function test_stream_reader_preserves_nested_data_escaped_quotes_unicode_and_chunk_boundaries(): void
    {
        $items = [
            ['ref' => 'A', 'prompt' => '¿Quién dijo "[camino]" y usó {estas palabras}?', 'slashes' => '\\\"', 'options' => [['text' => 'paz'], ['text' => 'amor']]],
            ['ref' => 'B', 'evidence' => str_repeat('Árbol, "palabra", {texto}, [otra cita] \\ ', 900)],
            ['ref' => 'C', 'nested' => ['values' => [false, true, null, 123, ['final' => 'Sí']]]],
        ];
        $this->assertSame($items, $this->read(json_encode($items, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)));
        $this->assertSame($items, $this->read(json_encode($items, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)));
        $this->assertSame([], $this->read(' [ ] '));
    }

    public function test_stream_reader_rejects_truncated_objects_invalid_separators_and_non_object_items(): void
    {
        foreach (['', '{}', '[{"ref":"A"}', '[{"ref":"A"},]', '[{"ref":"A"}{"ref":"B"}]', '[{"ref":"A"}] trailing', '[null]', '[42]', '[[]]', '[{"ref":"unterminated}]', '[{"ref":}]'] as $json) {
            try {
                $this->read($json);
                $this->fail('Malformed catalog accepted: '.$json);
            } catch (RuntimeException|JsonException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }
}
