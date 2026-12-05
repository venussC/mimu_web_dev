<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Credential;
use App\Services\WebAccessService;
use App\Services\AccountStateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('login');
    }

    public function store(
        Request $request,
        WebAccessService $access,
        AccountStateService $state
    ): RedirectResponse {

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'required' => 'Completa el correo y la contraseña.',
            'email.email' => 'Escribe un correo válido.',
        ]);

        $result = DB::transaction(function () use (
            $validated,
            $access,
            $state
        ) {

            $user = User::whereRaw(
                'LOWER(email) = ?',
                [strtolower(trim($validated['email']))]
            )->lockForUpdate()->first();

            if (!$user || $user->status !== 'ACTIVE') {
                return [
                    'error' => 'Correo o contraseña incorrectos.'
                ];
            }

            $credential = Credential::where(
                'user_id',
                $user->id
            )->lockForUpdate()->first();

            if (!$credential) {
                return [
                    'error' => 'Correo o contraseña incorrectos.'
                ];
            }

            if ($credential->locked_until) {

                if (Carbon::parse(
                    $credential->locked_until
                )->isFuture()) {
                    return [
                        'error' => 'Demasiados intentos. Intenta más tarde.'
                    ];
                }

                $credential->failed_attempts = 0;
                $credential->locked_until = null;
            }

            if (!password_verify(
                $validated['password'],
                $credential->password_hash
            )) {

                $credential->failed_attempts =
                    (int) $credential->failed_attempts + 1;

                if ($credential->failed_attempts >= 5) {
                    $credential->locked_until =
                        now()->addMinutes(15);
                }

                $credential->updated_at = now();
                $credential->save();

                return [
                    'error' => 'Correo o contraseña incorrectos.'
                ];
            }

            $credential->failed_attempts = 0;
            $credential->locked_until = null;
            $credential->updated_at = now();
            $credential->save();

            // Identificar el rol del usuario.

            $role = 'SCHOOL_ADMIN';

            $institutions = $access->institutions(
                $user,
                $role
            );

            if ($institutions->isEmpty()) {

                $role = 'TEACHER';

                $institutions = $access->institutions(
                    $user,
                    $role
                );
            }

            if ($institutions->isEmpty()) {
                return [
                    'error' => 'Esta cuenta no tiene acceso a MIMU Web.'
                ];
            }

            if ($institutions->count() > 1) {
                return [
                    'error' => 'Debes seleccionar una institución. Contacta al administrador.'
                ];
            }

            $credential->last_login_at = now();
            $credential->save();

            return [
                'user' => $user,
                'role' => $role,
                'institution_id' => $institutions->first()->id,
                'next_step' => $state->nextStep($user, $role),

                'credential_version' => hash_hmac(
                    'sha256',
                    $credential->password_hash,
                    config('app.key')
                ),
            ];
        });

        if (isset($result['error'])) {
            return back()
                ->withErrors(['email' => $result['error']])
                ->withInput($request->only('email'));
        }

        Auth::login($result['user']);

        $request->session()->regenerate();

        $request->session()->put([
            'web_role' => $result['role'],
            'institution_id' => $result['institution_id'],
            'credential_version' => $result['credential_version'],
        ]);

        // Primer ingreso: cambio obligatorio de contraseña.

        if ($result['next_step'] === 'CHANGE_PASSWORD') {
            return redirect()->route(
                'activation.password'
            );
        }

        // Aceptación obligatoria de términos.

        if ($result['next_step'] === 'ACCEPT_TERMS') {
            return redirect()->route(
                'activation.terms'
            );
        }

        // Cuenta activada.

        if ($result['role'] === 'SCHOOL_ADMIN') {
            return redirect()->route('admin.home');
        }

        return redirect()->route('teacher.home');
    }

    public function destroy(
        Request $request
    ): RedirectResponse {

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}