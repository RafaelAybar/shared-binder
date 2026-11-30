<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Responses\SuccessfulPasswordResetLinkRequestResponse;

class FortifyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        $this->configureViews();
        $this->configureRateLimiting();

        // Pedir el enlace para cambiar la contraseña responde lo mismo aunque el correo no
        // tenga cuenta, o aunque ya se pidiera hace menos de un minuto (y no se envíe otro).
        // Si no, el formulario serviría para averiguar qué correos están registrados.
        $this->app->bind(
            FailedPasswordResetLinkRequestResponse::class,
            fn () => new SuccessfulPasswordResetLinkRequestResponse(Password::RESET_LINK_SENT),
        );
    }

    /**
     * Fortify da las rutas y la lógica; las páginas son de Inertia. «status» es el aviso que
     * Fortify deja en la sesión, como «enlace enviado» o «contraseña cambiada».
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn () => Inertia::render('auth/Register'));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->string('email')->toString(),
            'token' => $request->route('token'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        // Fortify registra /user/confirm-password siempre. La pedirá el middleware
        // password.confirm antes de las acciones delicadas.
        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * El inicio de sesión lo limita Fortify (5 fallos por minuto para cada correo e IP).
     * «cuentas» limita por IP los formularios que se envían sin sesión y que dicen si un correo
     * tiene cuenta o mandan correos: crear cuenta, pedir el enlace y cambiar la contraseña.
     * Se aplica a todas las rutas de Fortify (config/fortify.php), pero solo cuenta en esas.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('cuentas', function (Request $request) {
            if (! $request->routeIs('register.store', 'password.email', 'password.update')) {
                return Limit::none();
            }

            // Sin response(), el aviso sería la página de error 429 de Laravel, en inglés.
            return Limit::perMinute(10)
                ->by($request->path().'|'.$request->ip())
                ->response(fn (Request $request, array $headers) => throw ValidationException::withMessages([
                    'email' => trans('auth.throttle', ['seconds' => $headers['Retry-After']]),
                ]));
        });
    }
}
