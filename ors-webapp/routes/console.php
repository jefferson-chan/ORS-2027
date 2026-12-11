<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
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
