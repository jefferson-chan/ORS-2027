<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateOrsUser extends Command
{
    protected $signature = 'ors:user {email} {name?}';

    protected $description = 'Create a login account for the ORS webpage';

    public function handle(): int
    {
        $email = filter_var((string) $this->argument('email'), FILTER_VALIDATE_EMAIL);
        if (! $email) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('An account already exists for that email.');

            return self::FAILURE;
        }

        $username = trim((string) $this->ask('Username'));
        if (
            $username === ''
            || strlen($username) > 255
            || preg_match('/\A[a-zA-Z0-9_-]+\z/', $username) !== 1
        ) {
            $this->error('Enter a username using only letters, numbers, dashes, or underscores.');

            return self::FAILURE;
        }

        if (User::where('username', $username)->exists()) {
            $this->error('That username is already in use.');

            return self::FAILURE;
        }

        $password = $this->secret('Password (minimum 12 characters)');
        $confirmation = $this->secret('Confirm password');

        if (strlen($password) < 12 || ! hash_equals($password, $confirmation)) {
            $this->error('Passwords must match and be at least 12 characters long.');

            return self::FAILURE;
        }

        User::create([
            'name' => (string) ($this->argument('name') ?: strstr($email, '@', true)),
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $this->info('ORS login account created.');

        return self::SUCCESS;
    }
}
