<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Make (or reset) the test's login. The password is read from standard input,
 * so it never shows in the process list or shell history:
 *
 *   printf '%s' "$password" | php artisan testapp:user test@example.com
 */
#[Signature('testapp:user {email : The login}')]
#[Description('Make or reset a login for the server-kit test, password from standard input')]
class TestappUser extends Command
{
    public function handle(): int
    {
        $password = rtrim((string) stream_get_contents(STDIN), "\r\n");
        if (strlen($password) < 12) {
            $this->error('Give a password of 12 or more characters on standard input.');

            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => 'server-kit test', 'password' => $password],
        );

        $this->info("Login ready: {$user->email}");

        return self::SUCCESS;
    }
}
