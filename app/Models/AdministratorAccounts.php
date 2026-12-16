<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdministratorAccounts
{
    public function save(User $user, array $attributes): User
    {
        return DB::transaction(function () use ($user, $attributes): User {
            $active = $this->lockActive();
            $record = $user->exists ? User::query()->lockForUpdate()->findOrFail($user->id) : $user;
            $role = array_key_exists('role', $attributes) ? $attributes['role'] : $record->role;
            $disabled = array_key_exists('disabled_at', $attributes) ? $attributes['disabled_at'] : $record->disabled_at;
            $this->guard($active, $record, $role !== 'super_admin' || $disabled !== null);
            if ($disabled !== null) {
                $attributes['remember_token'] = null;
            }

            $record->forceFill($attributes)->save();

            if ($disabled !== null && config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $record->id)->delete();
            }

            return $record;
        }, attempts: 3);
    }

    public function delete(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $active = $this->lockActive();
            $record = User::query()->lockForUpdate()->findOrFail($user->id);
            $this->guard($active, $record, true);
            $record->delete();
        }, attempts: 3);
    }

    private function lockActive(): Collection
    {
        return User::query()->where('role', 'super_admin')->whereNull('disabled_at')->orderBy('id')->lockForUpdate()->get(['id']);
    }

    private function guard(Collection $active, User $user, bool $removesAccess): void
    {
        if ($removesAccess && $active->count() === 1 && $active->contains($user->id)) {
            throw ValidationException::withMessages(['role' => 'Keep at least one active Super Admin.']);
        }
    }
}
