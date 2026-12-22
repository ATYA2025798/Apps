<?php

namespace App\Actions\Students;

use App\Models\Student;
use App\Models\User;

/** The student signs in with their phone, so a new phone in the file moves the login too. False when another account uses it. */
class SyncLoginPhone
{
    public function handle(Student $student): bool
    {
        $user = $student->user;
        if (! $user || $user->phone === $student->phone) {
            return true;
        }
        if (User::query()->where('phone', $student->phone)->whereKeyNot($user->id)->exists()) {
            return false;
        }
        $user->update(['phone' => $student->phone]);

        return true;
    }
}
