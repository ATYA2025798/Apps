<?php

namespace App\Actions\Students;

use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Messaging\MessagingChannel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Give a student access to the mobile app: user account (login = phone) with a fresh 6-digit password.
 * Returns the plain password once plus a wa.me link with a ready Arabic message. Re-running resets the password.
 */
class ActivateAppAccount
{
    public function __construct(private MessagingChannel $channel) {}

    /** @return array{user: User, password: string, link: ?string} */
    public function handle(Student $student): array
    {
        $password = (string) random_int(100000, 999999);

        return DB::transaction(function () use ($student, $password) {
            $user = $student->user ?? User::query()->where('phone', $student->phone)->first();
            if ($user?->student && $user->student->isNot($student)) {
                throw new BusinessRuleException(__('academia.student.phone_of_other', ['name' => $user->student->name]), 'phone');
            }
            if ($user && ! $user->isStudent() && $user->roles()->exists()) {
                throw new BusinessRuleException(__('academia.student.phone_taken'), 'phone');
            }
            $user ??= new User;
            // Brothers and sisters often share one email; it is not needed to sign in, so it never blocks the account.
            $email = $student->email && User::query()->where('email', $student->email)->whereKeyNot($user->id ?? 0)->doesntExist() ? $student->email : null;
            $user->fill(['name' => $student->name, 'phone' => $student->phone, 'email' => $email, 'password' => $password, 'is_active' => true]);
            $user->save();
            $user->syncRoles([Role::Student->value]);
            $user->tokens()->delete();
            $student->update(['user_id' => $user->id]);

            $text = __('academia.student.app_message', [
                'name' => $student->name, 'academy' => config('academia.academy_name'),
                'phone' => $student->phone, 'password' => $password,
            ]);

            return ['user' => $user, 'password' => $password, 'link' => $this->channel->send($student->phone, $text)];
        });
    }
}
