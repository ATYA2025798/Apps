<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** A new random password for one app account. Every phone signed in with the old one has to sign in again. */
class IssuePassword
{
    /** @return string the plain password: shown once to the staff member, stored only as a hash */
    public function handle(User $user): string
    {
        $password = self::random();
        DB::transaction(function () use ($user, $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();
        });

        return $password;
    }

    public static function random(): string
    {
        return Str::password(10, symbols: false);
    }
}
