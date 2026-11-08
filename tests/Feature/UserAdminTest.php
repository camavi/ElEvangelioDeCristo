<?php

namespace Tests\Feature;

use App\Models\LiveQuizRoom;
use App\Models\QuizAttempt;
use App\Models\SavedResource;
use App\Models\User;
use App\Notifications\VerifyAccountEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class UserAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['email' => 'ccamavi@gmail.com']);
    }

    public function test_only_verified_administrator_can_access_every_user_action(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $target = User::factory()->unverified()->create();
        $actions = [
            ['GET', route('account.users'), []],
            ['GET', route('account.users.edit', $target), []],
            ['PATCH', route('account.users.update', $target), ['name' => 'Changed', 'email' => $target->email]],
            ['POST', route('account.users.resend', $target), []],
            ['DELETE', route('account.users.destroy', $target), ['confirmation_email' => $target->email]],
        ];
        foreach ($actions as [$method, $url, $data]) {
            $this->call($method, $url, $data)->assertRedirect(route('login'));
        }
        $this->actingAs(User::factory()->create());
        foreach ($actions as [$method, $url, $data]) {
            $this->call($method, $url, $data)->assertForbidden();
        }
        $this->get(route('dashboard'))->assertDontSee(route('account.users'));
        $this->actingAs(User::factory()->unverified()->create(['email' => 'ccamavi@gmail.com']));
        foreach ($actions as [$method, $url, $data]) {
            $this->call($method, $url, $data)->assertRedirect(route('verification.notice'));
        }
        $this->assertSame($target->name, $target->fresh()->name);
        Notification::assertNothingSent();
    }

    public function test_admin_can_search_filter_and_open_user_details_privately(): void
    {
        $admin = $this->admin();
        $target = User::factory()->unverified()->create(['name' => '<script>alert(1)</script>', 'email' => 'pending@example.com']);
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee(route('account.users'));
        $this->get(route('account.users', ['q' => 'pending@', 'status' => 'pending']))->assertOk()
            ->assertSee($target->email)->assertDontSee($admin->email)->assertSee($target->name)->assertDontSee($target->name, false)
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get(route('account.users', ['status' => 'verified']))->assertOk()->assertDontSee($target->email);
        $this->get(route('account.users.edit', $target))->assertOk()->assertSee('Reenviar verificación')->assertSee('Eliminar definitivamente')->assertSee('Configuración activa:');
    }

    public function test_email_change_requires_new_verification_and_removes_old_reset_token(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $target = User::factory()->create();
        Password::broker()->createToken($target);
        $this->actingAs($this->admin())->from(route('account.users.edit', $target))
            ->patch(route('account.users.update', $target), ['name' => 'Nuevo nombre', 'email' => ' NEW@example.com ', 'email_verified_at' => now(), 'password' => 'ignored'])
            ->assertRedirect(route('account.users.edit', $target))->assertSessionHas('status');
        $this->assertDatabaseHas('users', ['id' => $target->id, 'name' => 'Nuevo nombre', 'email' => 'new@example.com', 'email_verified_at' => null, 'password' => $target->password]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $target->email]);
        Notification::assertSentTo($target->fresh(), VerifyAccountEmail::class);
    }

    public function test_name_only_change_preserves_verification_and_duplicate_email_is_rejected(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $target = User::factory()->create();
        $admin = $this->admin();
        $this->actingAs($admin)->patch(route('account.users.update', $target), ['name' => 'Nuevo nombre', 'email' => $target->email])->assertSessionHas('status');
        $this->assertSame($target->email_verified_at->timestamp, $target->fresh()->email_verified_at->timestamp);
        $this->patch(route('account.users.update', $target), ['name' => 'Bad', 'email' => $admin->email])->assertSessionHasErrors('email');
        $this->assertSame('Nuevo nombre', $target->fresh()->name);
        Notification::assertNothingSent();
    }

    public function test_resend_notifies_only_unverified_user_and_is_throttled(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $target = User::factory()->unverified()->create();
        $this->actingAs($this->admin())->post(route('account.users.resend', $target))->assertSessionHas('status');
        Notification::assertSentToTimes($target, VerifyAccountEmail::class, 1);
        $this->post(route('account.users.resend', $target))->assertTooManyRequests();
    }

    public function test_log_transport_does_not_claim_a_real_email_was_sent(): void
    {
        Notification::fake();
        config(['mail.default' => 'log']);
        $target = User::factory()->unverified()->create();
        $this->actingAs($this->admin())->post(route('account.users.resend', $target))
            ->assertSessionHas('warning', 'No se ha enviado un correo real: el transporte activo es «log». Configura SMTP en el servidor.')
            ->assertSessionMissing('status');
        Notification::assertSentTo($target, VerifyAccountEmail::class);
    }

    public function test_verified_account_does_not_receive_another_verification_email(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $target = User::factory()->create();
        $this->actingAs($this->admin())->post(route('account.users.resend', $target))->assertSessionHas('status');
        Notification::assertNothingSent();
    }

    public function test_mail_failure_leaves_account_pending_and_reports_failure(): void
    {
        $target = User::factory()->unverified()->create();
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('Mail unavailable'));
        $this->actingAs($this->admin())->post(route('account.users.resend', $target))->assertSessionHas('warning');
        $this->assertNull($target->fresh()->email_verified_at);
    }

    public function test_delete_requires_exact_email_and_removes_account_activity_sessions_and_reset_token(): void
    {
        $target = User::factory()->create();
        $attempt = QuizAttempt::factory()->create(['user_id' => $target->id]);
        $favorite = SavedResource::factory()->create(['user_id' => $target->id]);
        $room = LiveQuizRoom::factory()->create(['user_id' => $target->id]);
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'target-session', 'user_id' => $target->id, 'payload' => '', 'last_activity' => now()->timestamp]);
        Password::broker()->createToken($target);
        $this->actingAs($this->admin())->delete(route('account.users.destroy', $target), ['confirmation_email' => 'wrong@example.com'])->assertSessionHasErrors('confirmation_email');
        $this->assertModelExists($target);
        $this->delete(route('account.users.destroy', $target), ['confirmation_email' => $target->email])->assertRedirect(route('account.users'));
        $this->assertModelMissing($target);
        $this->assertModelMissing($attempt);
        $this->assertModelMissing($favorite);
        $this->assertModelMissing($room);
        $this->assertDatabaseMissing('sessions', ['id' => 'target-session']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $target->email]);
    }

    public function test_invalid_profile_data_is_rejected_without_changing_the_account(): void
    {
        $target = User::factory()->create();
        $this->actingAs($this->admin())->patch(route('account.users.update', $target), ['name' => '', 'email' => ['invalid']])->assertSessionHasErrors(['name', 'email']);
        $this->patch(route('account.users.update', $target), ['name' => 'Name', 'email' => 'invalid'])->assertSessionHasErrors('email');
        $this->assertSame($target->email, $target->fresh()->email);
        $this->assertSame($target->name, $target->fresh()->name);
    }

    public function test_admin_mutations_require_csrf_in_production(): void
    {
        $target = User::factory()->unverified()->create();
        $this->actingAs($this->admin());
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->patch(route('account.users.update', $target), ['name' => 'Changed', 'email' => $target->email])->assertStatus(419);
        $this->post(route('account.users.resend', $target))->assertStatus(419);
        $this->delete(route('account.users.destroy', $target), ['confirmation_email' => $target->email])->assertStatus(419);
        $this->assertModelExists($target);
    }

    public function test_admin_cannot_delete_self_or_change_own_email(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->delete(route('account.users.destroy', $admin), ['confirmation_email' => $admin->email])->assertForbidden();
        $this->patch(route('account.users.update', $admin), ['name' => 'Changed', 'email' => 'other@example.com'])->assertForbidden();
        $this->assertModelExists($admin);
        $this->assertSame('ccamavi@gmail.com', $admin->fresh()->email);
    }
}
