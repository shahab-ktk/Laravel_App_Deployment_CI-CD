<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class MakeAdmin extends Command
{
    protected $signature = 'sabzicart:make-admin {email : Email address to promote}';

    protected $description = 'Promote an existing SabziCart account to administrator';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $emailValidation = Validator::make(['email' => $email], [
            'email' => ['required', 'email', 'max:190'],
        ]);

        if ($emailValidation->fails()) {
            $this->error('Please provide a valid email address.');
            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            $name = trim((string) $this->ask('Administrator name'));
            if ($name === '') {
                $this->error('Administrator name is required.');
                return self::FAILURE;
            }

            $password = $this->secret('Set a password (10+ characters, letters and numbers)');
            $passwordValidation = Validator::make(['password' => $password], [
                'password' => ['required', Password::min(10)->letters()->numbers()],
            ]);

            if ($passwordValidation->fails()) {
                $this->error($passwordValidation->errors()->first('password'));
                return self::FAILURE;
            }

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'is_admin' => true,
            ]);
        } else {
            if (! $this->confirm("Promote {$user->email} to administrator?", true)) {
                return self::FAILURE;
            }

            $user->forceFill(['is_admin' => true])->save();
        }

        $this->info("{$user->email} now has administrator access.");

        return self::SUCCESS;
    }
}
