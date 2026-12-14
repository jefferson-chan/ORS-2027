<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Console\Command\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ors:make-admin {email}', function (string $email): int {
    $user = User::query()->where('email', $email)->first();
    if (! $user) {
        $this->error('No account was found for that email. Register the account first.');

        return Command::FAILURE;
    }

    $user->forceFill([
        'approval_status' => 'approved',
        'is_admin' => true,
    ])->save();

    $this->info("{$user->email} can now sign in as an ORS administrator.");

    return Command::SUCCESS;
})->purpose('Approve and promote a registered account to ORS administrator');

Artisan::command('ors:create-admin {email : Email address for the new administrator}', function (string $email): int {
    $validator = Validator::make(
        ['email' => $email, 'username' => 'admin'],
        [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'username' => ['unique:users,username'],
        ],
    );

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return Command::FAILURE;
    }

    if (! $this->input->isInteractive()) {
        $this->error('An interactive terminal is required to enter the password securely.');

        return Command::FAILURE;
    }

    $password = $this->secret('Administrator password (at least 8 characters)');
    $confirmation = $this->secret('Confirm administrator password');
    $validator = Validator::make(
        ['password' => $password, 'password_confirmation' => $confirmation],
        ['password' => ['required', 'string', 'min:8', 'confirmed']],
    );

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return Command::FAILURE;
    }

    User::create([
        'name' => 'Administrator',
        'full_name' => 'Administrator',
        'username' => 'admin',
        'email' => $email,
        'password' => $password,
        'approval_status' => 'approved',
        'is_admin' => true,
    ]);

    $this->info('Administrator created. Sign in with username admin.');

    return Command::SUCCESS;
})->purpose('Create an approved admin account using an interactive password prompt');
