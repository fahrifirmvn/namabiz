<?php

namespace App\Livewire\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use RuntimeException;

class DeleteAccount
{
    public function __invoke(User $user): void
    {
        $user->getConnection()->transaction(function () use ($user): void {
            $user->tokens()->delete();
            Password::deleteToken($user);

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table'))
                    ->where('user_id', $user->id)
                    ->delete();
            }

            throw_unless($user->delete(), RuntimeException::class, 'Could not delete the user account.');
        });

        Auth::guard('web')->logoutCurrentDevice();
        Session::invalidate();
        Session::regenerateToken();
    }
}
