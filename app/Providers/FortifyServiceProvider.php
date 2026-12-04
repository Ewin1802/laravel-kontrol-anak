<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // CreateNewUser dipakai oleh API pendaftaran; rute daftar web Fortify dimatikan.
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // Tampilan memakai tema Emerald panel admin.
        Fortify::loginView(fn () => view('admin.login'));
        Fortify::twoFactorChallengeView(fn () => view('admin.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('admin.confirm-password'));

        // Hanya akun ADMIN yang aktif yang boleh masuk panel.
        // Orang tua login lewat aplikasi Flutter (token Sanctum), bukan di sini.
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', Str::lower($request->input('email')))->first();

            if ($user
                && $user->isAdmin()
                && $user->isActive()
                && Hash::check($request->input('password'), $user->password)) {
                $user->forceFill(['last_login_at' => now()])->save();

                return $user;
            }

            return null;
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }
}
