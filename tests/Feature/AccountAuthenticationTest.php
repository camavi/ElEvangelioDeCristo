<?php

namespace Tests\Feature;

use App\AccountMailDelivery;
use App\Models\User;
use App\Notifications\ResetAccountPassword;
use App\Notifications\VerifyAccountEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function registration(array $overrides = []): array
    {
        return array_merge(['name' => 'María', 'email' => 'MARIA@example.net', 'password' => 'MiCaminoSeguro2026', 'password_confirmation' => 'MiCaminoSeguro2026'], $overrides);
    }

    private function verificationUrl(User $user, int $minutes = 60): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutes), ['id' => $user->id, 'hash' => sha1($user->email)]);
    }

    public function test_registration_creates_an_unverified_account_and_sends_a_spanish_verification(): void
    {
        Notification::fake();
        $this->post('/registro', $this->registration(['email_verified_at' => now(), 'is_admin' => true]))->assertRedirect(route('verification.notice'));
        $user = User::firstOrFail();
        $this->assertSame('maria@example.net', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('MiCaminoSeguro2026', $user->password));
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, VerifyAccountEmail::class);
        $this->get('/mi-espacio')->assertRedirect(route('verification.notice'));
    }

    public function test_invalid_duplicate_or_oversized_passwords_are_rejected(): void
    {
        Notification::fake();
        $this->post('/registro', $this->registration(['password' => 'short', 'password_confirmation' => 'short']))->assertSessionHasErrors('password');
        $this->post('/registro', $this->registration(['password' => str_repeat('é', 40).'1', 'password_confirmation' => str_repeat('é', 40).'1']))->assertSessionHasErrors('password');
        User::factory()->create(['email' => 'maria@example.net']);
        $this->post('/registro', $this->registration())->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
        Notification::assertNothingSent();
    }

    public function test_registration_survives_smtp_failure_and_can_retry_verification(): void
    {
        $this->mock(AccountMailDelivery::class)->shouldReceive('send')->once()->andReturnFalse();
        $this->post('/registro', $this->registration())->assertRedirect(route('verification.notice'))->assertSessionHas('warning');
        $this->assertDatabaseCount('users', 1);
        $this->assertAuthenticated();
        $this->app->forgetInstance(AccountMailDelivery::class);
        Notification::fake();
        $this->post('/verificar-correo')->assertRedirect();
        Notification::assertSentTo(User::first(), VerifyAccountEmail::class);
    }

    public function test_verification_requires_the_right_user_hash_and_unexpired_signature(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $this->actingAs($user)->get($this->verificationUrl($other))->assertForbidden();
        $this->get($this->verificationUrl($user, -1))->assertForbidden();
        $url = $this->verificationUrl($user);
        $this->get(str_replace(sha1($user->email), str_repeat('a', 40), $url))->assertForbidden();
        $this->get($url)->assertRedirect(route('dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get('/mi-espacio')->assertOk()->assertSee($user->name)->assertSee('Correo verificado');
    }

    public function test_login_logout_and_unverified_redirects_work(): void
    {
        $user = User::factory()->create(['email' => 'maria@example.net', 'password' => 'MiCaminoSeguro2026']);
        $this->get('/mi-espacio')->assertRedirect(route('login'));
        $this->post('/acceder', ['email' => 'MARIA@example.net', 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/acceder', ['email' => ' MARIA@example.net ', 'password' => 'MiCaminoSeguro2026', 'remember' => '1'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get('/registro')->assertRedirect(route('dashboard'));
        $this->post('/salir')->assertRedirect(route('home'));
        $this->assertGuest();
        $user->forceFill(['email_verified_at' => null])->save();
        $this->post('/acceder', ['email' => $user->email, 'password' => 'MiCaminoSeguro2026'])->assertRedirect(route('verification.notice'));
    }

    public function test_verification_link_opened_while_signed_out_continues_after_login(): void
    {
        $user = User::factory()->unverified()->create(['password' => 'MiCaminoSeguro2026']);
        $url = $this->verificationUrl($user);
        $this->get($url)->assertRedirect(route('login'));
        $this->post('/acceder', ['email' => $user->email, 'password' => 'MiCaminoSeguro2026'])->assertRedirect($url);
        $this->get($url)->assertRedirect(route('dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_reset_request_does_not_disclose_whether_an_email_is_registered(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'maria@example.net']);
        $this->post('/recuperar-contrasena', ['email' => 'MARIA@example.net'])->assertRedirect();
        $known = session('status');
        Notification::assertSentTo($user, ResetAccountPassword::class);
        $this->post('/recuperar-contrasena', ['email' => 'unknown@example.net'])->assertRedirect();
        $this->assertSame($known, session('status'));
        $this->assertDatabaseCount('password_reset_tokens', 1);
    }

    public function test_reset_tokens_are_single_use_expire_and_rotate_remember_tokens(): void
    {
        $user = User::factory()->create(['email' => 'maria@example.net']);
        $remember = $user->remember_token;
        $token = Password::createToken($user);
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'MiNuevaClave2026', 'password_confirmation' => 'MiNuevaClave2026'];
        $this->post('/restablecer-contrasena', array_merge($data, ['token' => 'invalid']))->assertSessionHasErrors('email');
        $this->post('/restablecer-contrasena', $data)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('MiNuevaClave2026', $user->fresh()->password));
        $this->assertNotSame($remember, $user->fresh()->remember_token);
        $this->post('/restablecer-contrasena', $data)->assertSessionHasErrors('email');
        $data['token'] = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post('/restablecer-contrasena', $data)->assertSessionHasErrors('email');
    }

    public function test_profile_name_is_editable_but_email_is_immutable_on_the_server(): void
    {
        Notification::fake();
        $user = User::factory()->create(['name' => 'María', 'email' => 'maria@example.net', 'password' => 'MiCaminoSeguro2026']);
        $verifiedAt = $user->email_verified_at;
        $this->actingAs($user)->get('/mi-espacio')->assertOk()->assertSee('readonly', false)->assertDontSee('profile-current-password');
        $this->patch('/mi-espacio/perfil', ['name' => 'María nueva'])->assertRedirect();
        $this->assertSame('María nueva', $user->fresh()->name);
        $this->patch('/mi-espacio/perfil', ['name' => 'Nombre bloqueado', 'email' => 'new@example.net', 'current_password' => 'MiCaminoSeguro2026'])->assertSessionHasErrors('email');
        $this->assertSame('maria@example.net', $user->fresh()->email);
        $this->assertSame('María nueva', $user->fresh()->name);
        $this->assertTrue($verifiedAt->equalTo($user->fresh()->email_verified_at));
        Notification::assertNothingSent();
    }

    public function test_unverified_user_cannot_change_the_email_through_the_profile_endpoint(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'original@example.net', 'password' => 'MiCaminoSeguro2026']);
        $this->actingAs($user)->get('/verificar-correo')->assertOk()->assertDontSee('correct-email');
        $this->patch('/mi-espacio/perfil', ['name' => $user->name, 'email' => 'other@example.net', 'current_password' => 'MiCaminoSeguro2026'])->assertRedirect(route('verification.notice'));
        $this->assertSame('original@example.net', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_password_change_checks_current_password_and_invalidates_old_sessions(): void
    {
        $user = User::factory()->create(['password' => 'MiCaminoSeguro2026']);
        $oldHash = $user->password;
        $this->actingAs($user)->get('/mi-espacio')->assertOk();
        $this->put('/mi-espacio/contrasena', ['current_password' => 'wrong', 'password' => 'OtraClaveSegura2026', 'password_confirmation' => 'OtraClaveSegura2026'])->assertSessionHasErrorsIn('passwordChange', 'current_password');
        $this->put('/mi-espacio/contrasena', ['current_password' => 'MiCaminoSeguro2026', 'password' => 'OtraClaveSegura2026', 'password_confirmation' => 'OtraClaveSegura2026'])->assertRedirect();
        $this->assertTrue(Hash::check('OtraClaveSegura2026', $user->fresh()->password));
        $this->get('/mi-espacio')->assertOk();
        $this->withSession(['password_hash_web' => $oldHash])->get('/mi-espacio')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_private_pages_are_not_cacheable_and_do_not_expose_tokens_in_social_tags(): void
    {
        foreach (['/registro', '/acceder', '/recuperar-contrasena', '/restablecer-contrasena/sensitive-token?email=maria@example.net'] as $path) {
            $this->get($path)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertDontSee('property="og:url"', false);
        }
    }

    public function test_notifications_render_html_and_text_in_spanish_with_real_action_urls(): void
    {
        $user = User::factory()->unverified()->create(['name' => '<script>alert(1)</script>']);
        foreach ([new VerifyAccountEmail, new ResetAccountPassword('test-token')] as $notification) {
            $message = $notification->toMail($user);
            $this->assertStringContainsString('El Evangelio de Cristo', $message->subject);
            $this->assertStringContainsString('http', $message->viewData['actionUrl']);
            $this->assertNotEmpty(view($message->view['html'], $message->viewData)->render());
            $this->assertNotEmpty(view($message->view['text'], $message->viewData)->render());
            $this->assertStringNotContainsString('<script>alert(1)</script>', view($message->view['html'], $message->viewData)->render());
        }
    }

    public function test_login_is_rate_limited_and_csrf_is_required_in_production(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post('/acceder', ['email' => 'unknown@example.net', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/acceder', ['email' => 'unknown@example.net', 'password' => 'wrong'])->assertStatus(429);
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->post('/registro', $this->registration())->assertStatus(419);
    }
}
