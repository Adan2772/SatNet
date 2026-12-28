<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    /** Intentos fallidos permitidos por usuario antes de bloquearlo un rato (un PIN de 4 dígitos se adivina probando). */
    private const INTENTOS = 5;

    private const BLOQUEO_SEGUNDOS = 600;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['usuario' => Str::lower(trim((string) $request->input('usuario')))]);

        $datos = $request->validate([
            'usuario' => ['required', 'string', 'max:30'],
            // No se exige formato de PIN aquí: las cuentas anteriores al cambio todavía entran con su contraseña.
            'pin' => ['required', 'string', 'max:255'],
        ], [
            'usuario.required' => 'Escribe tu usuario.',
            'pin.required' => 'Escribe tu PIN.',
        ]);

        $llave = 'login:'.$datos['usuario'];

        if (RateLimiter::tooManyAttempts($llave, self::INTENTOS)) {
            $minutos = (int) ceil(RateLimiter::availableIn($llave) / 60);

            return back()
                ->withErrors(['usuario' => "Demasiados intentos con este usuario. Espera {$minutos} ".($minutos === 1 ? 'minuto' : 'minutos').' y vuelve a probar.'])
                ->onlyInput('usuario');
        }

        if (! Auth::attempt(['usuario' => $datos['usuario'], 'password' => $datos['pin']], $request->boolean('recordar'))) {
            RateLimiter::hit($llave, self::BLOQUEO_SEGUNDOS);
            $quedan = RateLimiter::remaining($llave, self::INTENTOS);

            return back()
                ->withErrors(['usuario' => 'El usuario o el PIN no son correctos.'
                    .($quedan > 0 && $quedan < self::INTENTOS ? " Te quedan {$quedan} ".($quedan === 1 ? 'intento' : 'intentos').'.' : '')])
                ->onlyInput('usuario');
        }

        RateLimiter::clear($llave);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
