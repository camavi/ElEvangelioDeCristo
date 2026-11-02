<?php

namespace Tests\Feature;

use App\ResultShare;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizStylesheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_stylesheets_do_not_contain_accidentally_overwritten_javascript(): void
    {
        foreach (glob(public_path('css/*.css')) as $path) {
            $styles = file_get_contents($path);
            $this->assertNotSame('', trim($styles), basename($path));
            $this->assertDoesNotMatchRegularExpression('/(?:\bdocument\.(?:querySelector|addEventListener)|\baddEventListener\s*\(|\b(?:const|let)\s+[\w$]+\s*=|\A\s*\(\(\)\s*=>)/', $styles, basename($path).' must contain CSS, not JavaScript.');
        }
    }

    public function test_quiz_styles_keep_setup_answers_results_and_interactive_formats(): void
    {
        $styles = file_get_contents(public_path('css/quiz.css'));
        foreach (['.quiz-hero', '.level-grid', '.level-card', '.length-grid', '.length-card', '.question-card', '.answer-option', '.quiz-progress', '.results-ring', '.live-invite-banner', '.quiz-clue-list', '.ordering-control', '.matching-control', '.multi-select-group'] as $selector) {
            $this->assertStringContainsString($selector, $styles, 'Missing quiz design: '.$selector);
        }
        $this->assertMatchesRegularExpression('/\.level-grid\s*\{[^}]*display\s*:\s*grid/', $styles);
        $this->assertMatchesRegularExpression('/\[hidden\][^{]*\{[^}]*display\s*:\s*none/', $styles);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width\s*:\s*760px\)/', $styles);
    }

    public function test_quiz_live_and_shared_results_load_the_current_stylesheet_version(): void
    {
        $shared = app(ResultShare::class)->forScore('reto', 'easy', 4, 5)['url'];
        foreach ([route('quiz'), route('live.index'), $shared] as $url) {
            $document = new DOMDocument;
            $previousErrors = libxml_use_internal_errors(true);
            $document->loadHTML($this->get($url)->assertOk()->getContent());
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
            $links = (new DOMXPath($document))->query('//head/link[@rel="stylesheet"]');
            $quizLinks = [];
            foreach ($links as $link) {
                $href = $link->getAttribute('href');
                if (parse_url($href, PHP_URL_PATH) === '/css/quiz.css') {
                    $quizLinks[] = $href;
                }
            }
            $this->assertCount(1, $quizLinks, $url);
            parse_str(parse_url($quizLinks[0], PHP_URL_QUERY) ?? '', $parameters);
            $this->assertSame(hash_file('sha256', public_path('css/quiz.css')), $parameters['v'] ?? null);
        }
    }
}
