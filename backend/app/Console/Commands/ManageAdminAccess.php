<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ManageAdminAccess extends Command
{
    protected $signature = 'admin:access {email} {action : grant or revoke} {--role= : Optional editor, sales or support role when granting}';
    protected $description = 'Explicitly grant or revoke access to the administrative panel';

    public function handle(): int
    {
        $action = $this->argument('action');
        if (!in_array($action, ['grant','revoke'], true)) {
            $this->error('Use grant or revoke.');
            return self::FAILURE;
        }
        $role = $this->option('role');
        if ($role !== null && ! in_array($role, ['editor','sales','support'], true)) {
            $this->error('Use editor, sales or support for --role.');
            return self::FAILURE;
        }
        return DB::transaction(function () use ($action, $role) {
            // Lock existing admin rows so simultaneous revocations cannot remove every admin.
            $admins = User::where('is_admin', true)->orderBy('id')->lockForUpdate()->get(['id']);
            $user = User::where('email', $this->argument('email'))->lockForUpdate()->first();
            if (!$user) { $this->error('User not found.'); return self::FAILURE; }
            if ($action === 'revoke' && $user->is_admin && $admins->count() <= 1) {
                $this->error('Cannot revoke the last administrator.');
                return self::FAILURE;
            }
            $user->forceFill([
                'is_admin'=>$action === 'grant' && $role === null,
                'admin_role'=>$action === 'grant' ? $role : null,
            ])->save();
            $this->info('Administrative access updated.');
            return self::SUCCESS;
        }, 3);
    }
}
