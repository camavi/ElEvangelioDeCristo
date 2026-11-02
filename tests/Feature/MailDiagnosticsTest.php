<?php

namespace Tests\Feature;

use App\Mail\ServerTestMail;
use Illuminate\Mail\SentMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Mockery;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class MailDiagnosticsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'ssl0.ovh.net', 'mail.mailers.smtp.port' => 465, 'mail.mailers.smtp.scheme' => 'smtps', 'mail.mailers.smtp.username' => 'secret-login@elevangeliodecristo.com', 'mail.mailers.smtp.password' => 'PASSWORD_MUST_NEVER_APPEAR', 'mail.from.address' => 'noreply@elevangeliodecristo.com']);
    }

    private function link(): string
    {
        return URL::temporarySignedRoute('mail.diagnostics', now()->addMinutes(30), ['to' => 'recipient@example.net']);
    }

    public function test_page_requires_a_valid_unexpired_untampered_link(): void
    {
        $this->get('/herramientas/correo')->assertForbidden();
        $expired = URL::temporarySignedRoute('mail.diagnostics', now()->subMinute(), ['to' => 'recipient@example.net']);
        $this->get($expired)->assertForbidden();
        $this->get(str_replace('recipient', 'attacker', $this->link()))->assertForbidden();
        $this->post('/herramientas/correo')->assertForbidden();
        $this->post($expired)->assertForbidden();
    }

    public function test_page_shows_safe_settings_and_never_sends_on_get(): void
    {
        Mail::fake();
        $this->get($this->link())->assertOk()->assertSee('ssl0.ovh.net')->assertSee('465')->assertSee('recipient@example.net')
            ->assertDontSee('secret-login@elevangeliodecristo.com')->assertDontSee('PASSWORD_MUST_NEVER_APPEAR')
            ->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Cache-Control', 'no-store, private');
        Mail::assertNothingSent();
    }

    public function test_sending_is_synchronous_allows_an_edited_recipient_and_redirects_after_success(): void
    {
        $url = $this->link();
        Mail::shouldReceive('mailer')->once()->with('smtp')->andReturnSelf();
        Mail::shouldReceive('to')->once()->with('second@example.net')->andReturnSelf();
        Mail::shouldReceive('send')->once()->with(Mockery::on(fn ($mail): bool => $mail instanceof ServerTestMail && filled($mail->reference) && filled($mail->sentAt)))->andReturn(Mockery::mock(SentMessage::class));
        $response = $this->post($url, ['recipient' => 'second@example.net', 'to' => 'ignored@example.net'])->assertRedirect()->assertSessionHas('mail_test_success');
        $this->get($response->headers->get('Location'))->assertOk()->assertSee('El servidor SMTP aceptó el mensaje')->assertSee('no confirma que el correo haya llegado')->assertSee('second@example.net');
    }

    public function test_log_mailer_and_placeholder_sender_do_not_claim_delivery(): void
    {
        Mail::fake();
        config(['mail.default' => 'log']);
        $this->post($this->link(), ['recipient' => 'recipient@example.net'])->assertSessionHasErrors('smtp')->assertSessionMissing('mail_test_success');
        config(['mail.default' => 'smtp', 'mail.from.address' => 'hello@example.com']);
        $this->post($this->link(), ['recipient' => 'recipient@example.net'])->assertSessionHasErrors('smtp')->assertSessionMissing('mail_test_success');
        Mail::assertNothingSent();
    }

    public function test_smtp_failure_has_a_safe_explanation_without_credentials_or_transcript(): void
    {
        $url = $this->link();
        Mail::shouldReceive('mailer')->once()->with('smtp')->andReturnSelf();
        Mail::shouldReceive('to')->once()->with('recipient@example.net')->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new TransportException('535 Authentication failed for secret-login@elevangeliodecristo.com PASSWORD_MUST_NEVER_APPEAR'));
        Log::spy();
        $this->followingRedirects()->post($url, ['recipient' => 'recipient@example.net'])->assertOk()->assertSee('El servidor rechazó la autenticación')->assertSee('Referencia del intento')->assertDontSee('El servidor SMTP aceptó el mensaje')->assertDontSee('PASSWORD_MUST_NEVER_APPEAR')->assertDontSee('secret-login@elevangeliodecristo.com');
        Log::shouldHaveReceived('warning')->once()->with('SMTP test failed', Mockery::on(fn (array $context): bool => $context['category'] === 'authentication' && ! str_contains(json_encode($context), 'PASSWORD_MUST_NEVER_APPEAR')));
    }

    public function test_cancelled_messages_are_not_reported_as_accepted(): void
    {
        Mail::shouldReceive('mailer')->once()->with('smtp')->andReturnSelf();
        Mail::shouldReceive('to')->once()->with('recipient@example.net')->andReturnSelf();
        Mail::shouldReceive('send')->once()->andReturnNull();
        $this->post($this->link(), ['recipient' => 'recipient@example.net'])->assertSessionHasErrors('smtp')->assertSessionMissing('mail_test_success');
    }

    public function test_send_endpoint_is_rate_limited_and_requires_csrf_in_production(): void
    {
        config(['mail.default' => 'log']);
        $url = $this->link();
        foreach (range(1, 3) as $attempt) {
            $this->post($url, ['recipient' => 'recipient@example.net'])->assertRedirect();
        }
        $this->post($url, ['recipient' => 'recipient@example.net'])->assertStatus(429);
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->post($url, ['recipient' => 'recipient@example.net'])->assertStatus(419);
    }

    public function test_ovh_sender_domain_mismatch_is_blocked_before_sending(): void
    {
        Mail::fake();
        config(['mail.from.address' => 'personal@gmail.com']);
        $this->post($this->link(), ['recipient' => 'recipient@example.net'])->assertSessionHasErrors('smtp')->assertSessionMissing('mail_test_success');
        Mail::assertNothingSent();
    }

    public function test_edited_recipient_is_validated_and_cannot_inject_headers(): void
    {
        Mail::fake();
        $this->post($this->link(), ['recipient' => "recipient@example.net\r\nBcc: other@example.net"])->assertSessionHasErrors('recipient');
        $this->post($this->link(), ['recipient' => 'not-an-email'])->assertSessionHasErrors('recipient');
        Mail::assertNothingSent();
    }

    public function test_email_has_html_plain_text_and_a_traceable_reference(): void
    {
        $mail = new ServerTestMail('TEST-REFERENCE', '2026-11-01T20:00:00+00:00');
        $mail->assertSeeInHtml('TEST-REFERENCE');
        $mail->assertSeeInText('TEST-REFERENCE');
        $mail->assertSeeInHtml('El Evangelio de Cristo');
        $this->assertStringContainsString('Prueba EEDC', $mail->envelope()->subject);
    }

    public function test_terminal_command_validates_the_address_and_link_lifetime(): void
    {
        $this->artisan('mail:test-link', ['recipient' => 'invalid'])->assertFailed();
        $this->artisan('mail:test-link', ['recipient' => 'recipient@example.net', '--minutes' => 90])->assertFailed();
        $this->artisan('mail:test-link', ['recipient' => 'recipient@example.net'])->expectsOutputToContain('/herramientas/correo?')->assertSuccessful();
    }
}
