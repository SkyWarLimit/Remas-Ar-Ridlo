<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configureAuthentication();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));
    }

    /**
     * Configure authentication logic.
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(function (Request $request): ?User {
            $rawEmail = $request->input('email');
            $rawPassword = $request->input('password');

            $email = is_string($rawEmail) ? mb_strtolower(trim($rawEmail)) : '';
            $password = is_string($rawPassword) ? $rawPassword : '';

            $errors = [];

            if ($email === '') {
                $errors['email'] = 'Alamat email wajib diisi.';
            } elseif (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Format alamat email tidak valid.';
            }

            if ($password === '') {
                $errors['password'] = 'Password wajib diisi.';
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();

            // Cek keberadaan akun & kecocokan password bersamaan agar tidak memicu user enumeration
            if ($user === null || ! Hash::check($password, $user->password)) {
                throw ValidationException::withMessages([
                    'email' => 'Email atau password yang Anda masukkan tidak sesuai.',
                ]);
            }

            // Status aktif baru diperiksa setelah password terbukti benar
            if (! $user->is_active) {
                throw ValidationException::withMessages([
                    'email' => 'Akun Anda sedang dinonaktifkan. Hubungi System Admin.',
                ]);
            }

            return $user;
        });
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $rawEmail = $request->input(Fortify::username());
            $email = is_string($rawEmail) ? trim($rawEmail) : '';
            $throttleKey = Str::transliterate(Str::lower($email).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}