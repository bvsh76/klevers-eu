<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Mail\AdminPasswordLink;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class InviteAdminUser extends Command
{
    protected $signature = 'admin:invite {email} {name} {--role=editor : admin или editor}';

    protected $description = 'Создать пользователя админки и отправить ему ссылку для установки пароля';

    public function handle(): int
    {
        $email = mb_strtolower((string) $this->argument('email'));
        $role = Role::tryFrom((string) $this->option('role'));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Некорректный e-mail.');

            return self::FAILURE;
        }

        if (! $role?->canAccessAdmin()) {
            $this->error('Роль должна быть admin или editor.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('Пользователь с таким e-mail уже есть.');

            return self::FAILURE;
        }

        $user = new User(['name' => (string) $this->argument('name'), 'email' => $email, 'password' => Str::random(64)]);
        $user->role = $role;
        $user->save();

        $token = Password::broker()->createToken($user);
        Mail::to($user)->send(AdminPasswordLink::for($user, $token, invite: true));

        $hours = intdiv((int) config('auth.passwords.users.expire'), 60);
        $this->info("Создан {$role->value} {$email}. Ссылка для установки пароля отправлена, действует {$hours} ч.");

        return self::SUCCESS;
    }
}
