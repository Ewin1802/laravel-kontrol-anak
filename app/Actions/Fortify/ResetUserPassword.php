<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    public function reset(User $user, array $input): void
    {
        Validator::make($input, ['password' => $this->passwordRules()], $this->passwordMessages())->validate();

        $user->forceFill(['password' => $input['password']])->save();

        // Setelah reset, semua sesi aplikasi lama dikeluarkan.
        $user->tokens()->delete();
    }
}
