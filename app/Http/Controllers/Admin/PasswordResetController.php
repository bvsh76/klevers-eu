<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AdminPasswordLink;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    private const SENT = 'Если этот e-mail есть в системе, мы отправили на него ссылку для смены пароля.';

    public function request(): View
    {
        return view('admin.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $email = mb_strtolower($request->validate(['email' => ['required', 'email']])['email']);
        $user = User::where('email', $email)->first();

        // Only admin/editor get a link; the answer is the same for everyone (no e-mail enumeration).
        if ($user?->canAccessAdmin()) {
            Password::sendResetLink(['email' => $email], function (User $user, string $token) {
                $mail = AdminPasswordLink::for($user, $token);
                defer(fn () => rescue(fn () => Mail::to($user)->send($mail)));
            });
        }

        return back()->with('status', self::SENT);
    }

    public function edit(Request $request, string $token): View
    {
        return view('admin.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)],
        ]);
        $data['email'] = mb_strtolower($data['email']);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Ссылка недействительна или устарела. Запросите новую.']);
        }

        return redirect()->route('admin.login')->with('status', 'Пароль сохранён. Войдите с новым паролем.');
    }
}
