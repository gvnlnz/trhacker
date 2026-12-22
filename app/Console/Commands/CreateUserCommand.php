<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;

#[Signature('user:create {username : Nome utente per il login} {--email= : Email facoltativa}')]
#[Description('Crea un utente chiedendo la password, che viene salvata cifrata')]
class CreateUserCommand extends Command
{
    public function handle(): int
    {
        $input = [
            'username' => $this->argument('username'),
            'email' => $this->option('email'),
            'password' => password('Password', required: true),
        ];

        $validator = Validator::make($input, [
            'username' => ['required', 'string', 'max:255', 'unique:users'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create($validator->validated());

        $this->info("Utente \"{$input['username']}\" creato.");

        return self::SUCCESS;
    }
}
