<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Creates the first administrator, or promotes / demotes an existing account.
 * No credentials are stored in the code: an existing account keeps its own password,
 * and a new account's password is typed at a hidden prompt.
 */
#[Signature('campusnotes:admin {email : The email address of the account} {--revoke : Turn the administrator back into a student}')]
#[Description('Grant (or revoke) CampusNotes administrator access')]
class MakeAdministrator extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']])->fails()) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($this->option('revoke')) {
            return $this->revoke($user, $email);
        }

        if ($user === null) {
            $user = $this->createAccount($email);

            if ($user === null) {
                return self::FAILURE;
            }
        }

        $user->forceFill(['role' => User::ROLE_ADMIN, 'suspended_at' => null])->save();

        $this->info($user->email.' is now a CampusNotes administrator. Sign in and open /admin.');

        return self::SUCCESS;
    }

    private function revoke(?User $user, string $email): int
    {
        if ($user === null) {
            $this->error('No account uses '.$email.'.');

            return self::FAILURE;
        }

        if ($user->isAdmin() && User::admins()->whereKeyNot($user->id)->doesntExist()) {
            $this->error('This is the only administrator. Make someone else an administrator first.');

            return self::FAILURE;
        }

        $user->forceFill(['role' => User::ROLE_STUDENT])->save();

        $this->info($user->email.' is now a student.');

        return self::SUCCESS;
    }

    /**
     * Ask for a name and a password, then create the account.
     */
    private function createAccount(string $email): ?User
    {
        if (! $this->input->isInteractive()) {
            $this->error('No account uses '.$email.'. Register it on the site first, or run this command interactively to create it.');

            return null;
        }

        $this->line('No account uses '.$email.' yet, so one will be created.');

        $name = trim((string) $this->ask('Full name'));
        $password = (string) $this->secret('Password (at least 8 characters)');
        $confirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make(
            ['name' => $name, 'password' => $password, 'password_confirmation' => $confirmation],
            ['name' => ['required', 'string', 'max:255'], 'password' => ['required', 'confirmed', Password::defaults()]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return null;
        }

        return User::create(['name' => $name, 'email' => $email, 'password' => $password]);
    }
}
