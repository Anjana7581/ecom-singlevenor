<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('store:create-admin', function () {
    $name = $this->ask('Administrator name');
    $email = strtolower(trim($this->ask('Administrator email')));
    $password = $this->secret('Password (minimum 12 characters)');
    $confirmation = $this->secret('Confirm password');

    if (strlen((string) $password) < 12 || $password !== $confirmation) {
        $this->error('Password confirmation failed or password is shorter than 12 characters.');
        return 1;
    }
    if (User::where('email', $email)->exists()) {
        $this->error('That email address already exists. Use a different email or promote the account through a reviewed admin procedure.');
        return 1;
    }

    User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password), 'is_admin' => true]);
    $this->info('Administrator account created. Keep the credentials private.');
    return 0;
})->purpose('Create the first administrator account securely');
