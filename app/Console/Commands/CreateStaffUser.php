<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateStaffUser extends Command
{
    protected $signature = 'emr:user {--name=} {--email=} {--role=} {--title=}';

    protected $description = 'Create a staff account (nurse, doctor, frontdesk or admin). The owner normally adds staff from the Staff screen; this is for scripting and recovery.';

    public function handle(): int
    {
        $name = $this->option('name') ?: text('Full name', required: true);
        $email = $this->option('email') ?: text('Email', required: true);
        $role = $this->option('role') ?: select('Role', User::ROLES, 'nurse');
        $title = $this->option('title') ?: text('Job title (optional)');
        $pass = password('Password (min 10 characters)', required: true);

        $v = Validator::make(compact('name', 'email', 'role', 'pass'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', 'in:'.implode(',', User::ROLES)],
            'pass' => ['required', Password::min(10)],
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        User::create(['name' => $name, 'email' => $email, 'role' => $role, 'title' => $title ?: null, 'password' => $pass, 'email_verified_at' => now()]);
        $this->info("Created {$role} account for {$email}.");

        return self::SUCCESS;
    }
}
