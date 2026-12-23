<?php

namespace Modules\Core\Providers;

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Responses\SuccessfulPasswordResetLinkRequestResponse;
use Modules\Core\Actions\ResetUserPassword;
use Modules\Core\Actions\UpdateUserPassword;
use Modules\Core\Models\AuditEvent;

class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Answers the same whether or not the email belongs to a user.
        $this->app->bind(
            FailedPasswordResetLinkRequestResponse::class,
            fn () => new SuccessfulPasswordResetLinkRequestResponse(PasswordBroker::RESET_LINK_SENT),
        );
    }

    public function boot(): void
    {
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        $this->setPasswordRules();
        $this->registerPages();
        $this->limitAttempts();
        $this->recordAuthEvents();
    }

    private function setPasswordRules(): void
    {
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(12)->letters()->numbers()->uncompromised()
            : Password::min(12)->letters()->numbers());
    }

    private function registerPages(): void
    {
        Fortify::loginView(fn () => Inertia::render('admin/auth/Login', ['status' => session('status')]));
        Fortify::requestPasswordResetLinkView(fn () => Inertia::render('admin/auth/ForgotPassword', ['status' => session('status')]));
        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('admin/auth/ResetPassword', [
            'token' => $request->route('token'),
            'email' => $request->query('email'),
        ]));
        Fortify::twoFactorChallengeView(fn () => Inertia::render('admin/auth/TwoFactorChallenge'));
        Fortify::confirmPasswordView(fn () => Inertia::render('admin/auth/ConfirmPassword'));
    }

    private function limitAttempts(): void
    {
        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(5)->by('login|'.Str::lower((string) $request->string('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by('login|'.$request->ip()),
        ]);
        RateLimiter::for('two-factor', fn (Request $request): Limit => Limit::perMinute(5)
            ->by('two-factor|'.($request->session()->get('login.id') ?? $request->ip())));
    }

    private function recordAuthEvents(): void
    {
        $forUsers = fn (string $name): \Closure => function (object $event) use ($name): void {
            // Customers will share these framework events but not this log.
            if ($event->user instanceof User) {
                AuditEvent::record($name, $event->user, userId: auth('web')->id() ?? $event->user->getKey());
            }
        };

        Event::listen(Login::class, $forUsers('auth.login'));
        Event::listen(Logout::class, $forUsers('auth.logout'));
        Event::listen(PasswordReset::class, $forUsers('auth.password_reset'));
        Event::listen(TwoFactorAuthenticationConfirmed::class, $forUsers('auth.two_factor_enabled'));
        Event::listen(TwoFactorAuthenticationDisabled::class, $forUsers('auth.two_factor_removed'));
        Event::listen(TwoFactorAuthenticationFailed::class, $forUsers('auth.two_factor_failed'));
        Event::listen(RecoveryCodesGenerated::class, $forUsers('auth.recovery_codes_generated'));
        Event::listen(RecoveryCodeReplaced::class, $forUsers('auth.recovery_code_used'));
        Event::listen(Failed::class, function (Failed $event): void {
            if ($event->guard === 'web') {
                AuditEvent::record('auth.login_failed', $event->user, ['email' => $event->credentials['email'] ?? null]);
            }
        });
    }
}
