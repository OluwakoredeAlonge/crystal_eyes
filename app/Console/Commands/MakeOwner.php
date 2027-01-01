<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeOwner extends Command
{
    protected $signature = 'emr:make-owner {email : Email of an existing doctor account}';

    protected $description = 'Make an existing doctor the clinic owner (only when the clinic has no owner yet, e.g. after upgrading).';

    public function handle(): int
    {
        if (User::where('is_owner', true)->exists()) {
            $this->error('This clinic already has an owner. There can only be one.');

            return self::FAILURE;
        }
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user || ! $user->isDoctor()) {
            $this->error('No doctor account with that email.');

            return self::FAILURE;
        }
        $user->forceFill(['is_owner' => true, 'owner_slot' => 1, 'is_active' => true])->save();
        $this->info("{$user->name} is now the clinic owner.");

        return self::SUCCESS;
    }
}
