<?php

namespace Tests\Feature;

use App\BibleQuestionReview;
use App\Models\BibleQuestion;
use App\Models\BibleQuestionOption;
use App\Models\BibleQuestionTranslation;
use App\Models\User;
use Database\Seeders\BibleQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class QuestionReviewTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['email' => 'ccamavi@gmail.com']);
    }

    private function question(string $prompt = '¿Quién creó todas las cosas?', array $attributes = []): BibleQuestion
    {
        $question = BibleQuestion::factory()->create(['qtype' => 'mcq', 'accepted_answers' => [], ...$attributes]);
        BibleQuestionTranslation::factory()->create(['bible_question_id' => $question->id, 'prompt' => $prompt, 'answer_text' => 'Dios', 'message' => 'Dios es el creador.']);
        BibleQuestionOption::factory()->create(['bible_question_id' => $question->id, 'option_key' => 'A', 'is_correct' => true, 'translations' => ['es' => 'Dios']]);
        BibleQuestionOption::factory()->create(['bible_question_id' => $question->id, 'option_key' => 'B', 'is_correct' => false, 'sort_order' => 2, 'translations' => ['es' => 'Un hombre']]);
        $question->update(['editorial_content_hash' => app(BibleQuestionReview::class)->contentHash($question)]);

        return $question->fresh(['translations', 'options']);
    }

    public function test_only_the_verified_owner_can_read_or_change_reviews_and_others_do_not_see_the_admin_link(): void
    {
        $question = $this->question();
        $data = ['checked' => true, 'content_hash' => $question->editorial_content_hash];
        $this->get(route('account.questions'))->assertRedirect(route('login'));
        $this->patch(route('account.questions.update', $question), $data)->assertRedirect(route('login'));
        $unverified = User::factory()->unverified()->create(['email' => 'ccamavi@gmail.com']);
        $this->actingAs($unverified)->get(route('account.questions'))->assertRedirect(route('verification.notice'));
        $this->patch(route('account.questions.update', $question), $data)->assertRedirect(route('verification.notice'));
        foreach (['other@example.com', 'ccamavi@gmail.com.attacker.example'] as $email) {
            $this->actingAs(User::factory()->create(['email' => $email]))->get(route('account.questions'))->assertForbidden();
            $this->patch(route('account.questions.update', $question), $data)->assertForbidden();
            $this->get(route('dashboard'))->assertOk()->assertDontSee(route('account.questions'));
        }
        $unverified->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($unverified)->get(route('account.questions'))->assertOk()->assertSee('Revisión de preguntas')->assertSee('Dios es el creador.')
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get(route('dashboard'))->assertOk()->assertSee('Revisar preguntas')->assertDontSee('@endpush', false)->assertSee('css/question-review.css');
        $this->assertTrue(Gate::forUser(User::factory()->make(['email' => 'CCAMAVI@GMAIL.COM']))->allows('review-bible-questions'));
    }

    public function test_checkboxes_persist_reviewer_and_time_support_unchecking_and_cover_identical_copies(): void
    {
        $this->freezeTime();
        $admin = $this->admin();
        $question = $this->question();
        $copy = $this->question(attributes: ['difficulty' => 'ultra']);
        $copy->translations->first()->update($question->translations->first()->only(['title', 'prompt', 'answer_text', 'message', 'hint']));
        $copy->update(['editorial_content_hash' => app(BibleQuestionReview::class)->contentHash($copy->fresh(['translations', 'options']))]);
        $this->assertSame($question->editorial_content_hash, $copy->editorial_content_hash);
        $this->actingAs($admin)->get(route('account.questions'))->assertOk()->assertViewHas('totals', ['all' => 1, 'checked' => 0]);
        $data = ['checked' => '1', 'content_hash' => $question->editorial_content_hash, 'editorial_checked_by' => 999];
        $this->patch(route('account.questions.update', $question), $data)->assertRedirect(route('account.questions').'#question-'.$question->id);
        foreach ([$question, $copy] as $item) {
            $item->refresh();
            $this->assertTrue($item->isEditoriallyChecked());
            $this->assertSame($admin->id, $item->editorial_checked_by);
            $this->assertSame(now()->toDateTimeString(), $item->editorial_checked_at->toDateTimeString());
        }
        $this->get(route('account.questions'))->assertOk()->assertSee('✓ Revisada')->assertViewHas('totals', ['all' => 1, 'checked' => 1]);
        $this->patchJson(route('account.questions.update', $question), ['checked' => '0', 'content_hash' => $question->editorial_content_hash])->assertOk()->assertJsonPath('checked', false)->assertJsonPath('audit', '')->assertJsonPath('totals.checked', 0)->assertJsonPath('totals.pending', 1)->assertHeader('Cache-Control', 'no-store, private');
        $this->assertFalse($question->fresh()->isEditoriallyChecked());
        $this->assertNull($copy->fresh()->editorial_checked_at);
        $this->patchJson(route('account.questions.update', $question), ['checked' => true, 'content_hash' => $question->editorial_content_hash])->assertOk()->assertJsonPath('checked', true)->assertJsonPath('totals.checked', 1)->assertJsonPath('totals.pending', 0)->assertJsonPath('audit', 'Revisada por '.$admin->name.' · '.now()->format('d/m/Y H:i T'));
    }

    public function test_search_filters_pagination_and_stale_submissions_are_handled(): void
    {
        $this->actingAs($this->admin());
        $first = $this->question('Una pregunta sobre Moisés');
        $second = $this->question('Una pregunta sobre Abraham', ['difficulty' => 'hard', 'tags' => ['who-am-i']]);
        $this->get(route('account.questions', ['q' => 'Moisés']))->assertOk()->assertSee('Una pregunta sobre Moisés')->assertDontSee('Una pregunta sobre Abraham');
        $this->get(route('account.questions', ['difficulty' => 'hard', 'format' => 'who-am-i']))->assertOk()->assertSee('Una pregunta sobre Abraham')->assertDontSee('Una pregunta sobre Moisés');
        $this->patch(route('account.questions.update', $first), ['checked' => true, 'content_hash' => $first->editorial_content_hash]);
        $this->get(route('account.questions', ['status' => 'checked']))->assertOk()->assertSee('Una pregunta sobre Moisés')->assertDontSee('Una pregunta sobre Abraham');
        $this->get(route('account.questions', ['status' => 'pending']))->assertOk()->assertDontSee('Una pregunta sobre Moisés')->assertSee('Una pregunta sobre Abraham');
        $this->get(route('account.questions', ['page' => 99]))->assertRedirect(route('account.questions', ['page' => 1]));
        $this->getJson(route('account.questions', ['difficulty' => 'invalid']))->assertUnprocessable();
        $second->translations->first()->update(['prompt' => 'Contenido actualizado']);
        $this->patchJson(route('account.questions.update', $second), ['checked' => true, 'content_hash' => $second->editorial_content_hash])->assertUnprocessable()->assertJsonValidationErrors('review');
        $this->assertNull($second->fresh()->editorial_checked_at);
        $this->patchJson(route('account.questions.update', $first), ['checked' => 'arbitrary', 'content_hash' => 'bad'])->assertUnprocessable();
        $this->assertTrue($first->fresh()->isEditoriallyChecked());
    }

    public function test_all_catalog_hashes_match_the_displayed_content_and_import_preserves_then_invalidates_a_check(): void
    {
        $this->seed(BibleQuestionSeeder::class);
        $admin = $this->admin();
        $review = app(BibleQuestionReview::class);
        foreach (BibleQuestion::with(['translations', 'options'])->lazyById(100) as $question) {
            $this->assertSame($question->editorial_content_hash, $review->contentHash($question), $question->ref);
        }
        $this->assertSame(2000, BibleQuestion::distinct()->count('editorial_content_hash'));
        $this->actingAs($admin)->get(route('account.questions'))->assertOk()->assertViewHas('questions', fn ($page): bool => $page->total() === 2000 && $page->count() === 20);
        foreach (['ordering', 'matching', 'multi_select', 'true_false'] as $type) {
            $question = BibleQuestion::where('qtype', $type)->with('translations')->firstOrFail();
            $this->get(route('account.questions', ['q' => $question->ref]))->assertOk()->assertSee($question->translations->firstWhere('lang', 'es')->prompt);
        }
        $question = BibleQuestion::where('ref', 'DRAFT_EASY_001')->firstOrFail();
        $this->patch(route('account.questions.update', $question), ['checked' => true, 'content_hash' => $question->editorial_content_hash])->assertRedirect();
        $this->seed(BibleQuestionSeeder::class);
        $this->assertTrue($question->fresh()->isEditoriallyChecked());
        $question->translations()->where('lang', 'es')->update(['message' => 'Explicación editorial nueva']);
        $question->refresh()->load(['translations', 'options']);
        $revisedHash = $review->contentHash($question);
        $this->patch(route('account.questions.update', $question), ['checked' => true, 'content_hash' => $revisedHash])->assertRedirect();
        $this->assertTrue($question->fresh()->isEditoriallyChecked());
        $this->seed(BibleQuestionSeeder::class);
        $this->assertFalse($question->fresh()->isEditoriallyChecked());
    }
}
