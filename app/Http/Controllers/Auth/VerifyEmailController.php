<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Marca el correo del usuario autenticado como verificado.
     *
     * `fulfill()` hace las dos cosas: marca la fecha y dispara el evento
     * `Verified`. Llamar a `markEmailAsVerified()` y después al evento a mano
     * obligaba a pasar un `User` donde se espera el contrato `MustVerifyEmail`,
     * que el modelo todavía no declara.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        $request->fulfill();

        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
