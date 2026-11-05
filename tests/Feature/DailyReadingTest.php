<?php

namespace Tests\Feature;

use App\DailyReadings;
use App\Models\DailyReading;
use App\Models\DailyReadingSetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyReadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_drafts_are_private_even_if_a_visitor_knows_the_address(): void
    {
        $reading = DailyReading::factory()->create();
        DailyReadingSetting::factory()->create();
        $this->get(route('daily', ['date' => '2026-01-01']))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('daily'))->assertNotFound();
        $this->get(route('account.daily'))->assertForbidden();
        $this->patch(route('account.daily.update', $reading), [])->assertForbidden();
        $this->post(route('account.daily.approve', $reading), [])->assertForbidden();
        $this->actingAs(User::factory()->unverified()->create(['email' => 'ccamavi@gmail.com']))->get(route('daily'))->assertNotFound();
    }

    public function test_admin_can_preview_and_edit_without_publishing(): void
    {
        $reading = DailyReading::factory()->create();
        DailyReadingSetting::factory()->create();
        $this->actingAs(User::factory()->create(['email' => 'ccamavi@gmail.com']));
        $this->get(route('daily', ['date' => '2026-01-01']))->assertOk()->assertSee($reading->title)->assertSee('Vista previa privada')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertDontSee('property="og:', false);
        $this->get(route('account.daily', ['month' => 1]))->assertOk()->assertSee($reading->title)->assertDontSee('@endpush');
        $this->get(route('account.daily.edit', $reading))->assertOk()->assertSee($reading->title);
        $this->post(route('account.daily.approve', $reading), ['content_hash' => $reading->content_hash])->assertRedirect();
        $this->assertTrue($reading->fresh()->isApproved());
        $this->assertFalse(DailyReadingSetting::find(1)->is_public);
        $payload = $reading->only(DailyReading::CONTENT_FIELDS) + ['content_hash' => $reading->content_hash, 'status' => 'review'];
        $payload['title'] = 'Un nuevo título revisado';
        $this->patch(route('account.daily.update', $reading), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse($reading->fresh()->isApproved());
        $this->post(route('account.daily.approve', $reading), ['content_hash' => $payload['content_hash']])->assertSessionHasErrors('content_hash');
    }

    public function test_publication_requires_an_approved_reserve_and_never_serves_drafts(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-01 12:00:00', 'Europe/Rome'));
        $reading = DailyReading::factory()->create();
        DailyReadingSetting::factory()->create();
        $this->actingAs(User::factory()->create(['email' => 'ccamavi@gmail.com']));
        $this->patch(route('account.daily.settings'), ['is_public' => 1, 'fallback_reading_id' => $reading->id])->assertSessionHasErrors('fallback_reading_id');
        $this->post(route('account.daily.approve', $reading), ['content_hash' => $reading->content_hash])->assertRedirect();
        $this->patch(route('account.daily.settings'), ['is_public' => 1, 'fallback_reading_id' => $reading->id])->assertRedirect()->assertSessionHasNoErrors();
        auth()->logout();
        $this->get(route('daily', ['date' => '2026-12-31']))->assertOk()->assertSee($reading->title)->assertDontSee('Vista previa privada')->assertSee('datetime="2026-01-01"', false);
        $this->get(route('home'))->assertOk()->assertSee(route('daily'), false);
        $this->travelTo(CarbonImmutable::parse('2026-01-02 12:00:00', 'Europe/Rome'));
        $this->get(route('daily'))->assertOk()->assertSee('selección de reserva');
        $reading->update(['status' => 'review']);
        $this->get(route('daily'))->assertNotFound();
        $this->travelBack();
    }

    public function test_leap_day_and_year_boundaries_keep_the_annual_dates(): void
    {
        DailyReading::factory()->create(['month_day' => '02-28']);
        DailyReadingSetting::factory()->create();
        $this->actingAs(User::factory()->create(['email' => 'ccamavi@gmail.com']));
        $this->get(route('daily', ['date' => '2028-02-29']))->assertOk()->assertSee('29 de febrero');
        $this->get(route('daily', ['date' => '2026-02-30']))->assertRedirect()->assertSessionHasErrors('date');
        $this->travelTo(CarbonImmutable::parse('2026-12-31 23:30:00', 'UTC'));
        $this->assertSame('2027-01-01', app(DailyReadings::class)->today()->format('Y-m-d'));
        $this->travelBack();
    }

    public function test_invalid_or_short_reflections_cannot_be_saved_or_approved(): void
    {
        $reading = DailyReading::factory()->create();
        $this->actingAs(User::factory()->create(['email' => 'ccamavi@gmail.com']));
        $payload = $reading->only(DailyReading::CONTENT_FIELDS) + ['content_hash' => $reading->content_hash, 'status' => 'review'];
        $payload['reflection'] = 'Una reflexión demasiado corta.';
        $this->patch(route('account.daily.update', $reading), $payload)->assertSessionHasErrors('reflection');
        $this->assertSame($reading->reflection, $reading->fresh()->reflection);
        $reading->update(['reflection' => 'Breve']);
        $this->post(route('account.daily.approve', $reading), ['content_hash' => $reading->content_hash])->assertSessionHasErrors('reflection');
        $this->assertFalse($reading->fresh()->isApproved());
    }
}
