<?php

namespace App\Console\Commands;

use App\Models\AdministratorAccounts;
use App\Models\User;
use Illuminate\Console\Command;

class ContentAdmin extends Command
{
    protected $signature = 'content:admin {email : Email address of an existing user} {--super-admin : Grant Super Admin access} {--revoke : Revoke content editor access}';

    protected $description = 'Grant or revoke access to the YOUN content portal';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('No existing user has that email address.');

            return self::FAILURE;
        }

        app(AdministratorAccounts::class)->save($user, [
            'role' => $this->option('revoke') ? null : ($this->option('super-admin') ? 'super_admin' : 'admin'),
        ]);
        $this->info($this->option('revoke') ? 'Content access revoked.' : 'Content access granted. Sign in at /admin.');

        return self::SUCCESS;
    }
}
