<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Mail\AdminPasswordLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDefer();
        Mail::fake();
    }

    private function user(Role $role, string $email = 'editor@example.com'): User
    {
        $user = User::factory()->create(['email' => $email, 'password' => 'old-password-123']);
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_login_page_links_to_password_reset(): void
    {
        $this->get(route('admin.login'))->assertSee(route('admin.password.request'), false);
        $this->get(route('admin.password.request'))->assertOk()->assertSee('Восстановление пароля');
    }

    public function test_editor_gets_reset_link(): void
    {
        $this->user(Role::Editor);

        $this->post(route('admin.password.email'), ['email' => 'Editor@Example.com'])
            ->assertSessionHas('status');

        Mail::assertSent(AdminPasswordLink::class, fn (AdminPasswordLink $mail) => $mail->hasTo('editor@example.com')
            && ! $mail->invite
            && str_contains($mail->url, '/admin/reset-password/'));
    }

    public function test_unknown_and_client_emails_get_same_answer_without_mail(): void
    {
        $this->user(Role::Client, 'client@example.com');

        $this->post(route('admin.password.email'), ['email' => 'nobody@example.com'])->assertSessionHas('status');
        $this->post(route('admin.password.email'), ['email' => 'client@example.com'])->assertSessionHas('status');

        Mail::assertNothingSent();
    }

    public function test_valid_token_sets_new_password(): void
    {
        $user = $this->user(Role::Editor);
        $token = Password::broker()->createToken($user);

        $this->get(route('admin.password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Новый пароль');

        $this->post(route('admin.password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-secret-pass-1',
            'password_confirmation' => 'new-secret-pass-1',
        ])->assertRedirect(route('admin.login'));

        $this->assertTrue(Hash::check('new-secret-pass-1', $user->fresh()->password));

        $this->post(route('admin.login.attempt'), ['email' => $user->email, 'password' => 'new-secret-pass-1'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_invalid_token_and_short_password_are_rejected(): void
    {
        $user = $this->user(Role::Editor);

        $this->post(route('admin.password.update'), [
            'token' => 'wrong-token',
            'email' => $user->email,
            'password' => 'new-secret-pass-1',
            'password_confirmation' => 'new-secret-pass-1',
        ])->assertSessionHasErrors('email');

        $this->post(route('admin.password.update'), [
            'token' => Password::broker()->createToken($user),
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('old-password-123', $user->fresh()->password));
    }

    public function test_invite_command_creates_editor_and_sends_link(): void
    {
        $this->artisan('admin:invite', ['email' => 'Client@Example.com', 'name' => 'Klevers'])->assertSuccessful();

        $user = User::where('email', 'client@example.com')->firstOrFail();
        $this->assertSame(Role::Editor, $user->role);

        Mail::assertSent(AdminPasswordLink::class, fn (AdminPasswordLink $mail) => $mail->hasTo('client@example.com')
            && $mail->invite
            && str_contains($mail->url, '/admin/reset-password/'));

        $this->artisan('admin:invite', ['email' => 'client@example.com', 'name' => 'Again'])->assertFailed();
        $this->artisan('admin:invite', ['email' => 'x@example.com', 'name' => 'X', '--role' => 'client'])->assertFailed();
    }

    public function test_link_mail_renders(): void
    {
        $html = (new AdminPasswordLink('https://example.com/admin/reset-password/abc', invite: true))->render();

        $this->assertStringContainsString('Доступ к админке', $html);
        $this->assertStringContainsString('https://example.com/admin/reset-password/abc', $html);
    }
}
