<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Credential;
use App\Services\AccountStateService;
use App\Services\WebAccessService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ActivationController extends Controller
{
    private function nextRoute(
        Request $request,
        User $user,
        AccountStateService $state
    ): string {

        $nextStep = $state->nextStep($user, 'TEACHER');

        if ($nextStep === 'CHANGE_PASSWORD') {
            return 'activation.password';
        }

        if ($nextStep === 'ACCEPT_TERMS') {
            return 'activation.terms';
        }

        return $request->session()->get('web_role')
            === 'SCHOOL_ADMIN'
            ? 'admin.home'
            : 'teacher.home';
    }

    private function validateAccess(
        Request $request,
        User $user
    ): void {

        $role = $request->session()->get('web_role');

        $institutionId = $request->session()
            ->get('institution_id');

        if (
            !in_array(
                $role,
                ['TEACHER'],
                true
            ) ||
            !$institutionId ||
            !app(WebAccessService::class)
                ->institutions($user, $role)
                ->contains('id', $institutionId)
        ) {
            abort(403, 'No tienes permisos para acceder.');
        }
    }

    private function validateCredential(
        Request $request,
        Credential $credential
    ): void {

        $version = hash_hmac(
            'sha256',
            $credential->password_hash,
            config('app.key')
        );

        if (!hash_equals(
            $version,
            (string) $request->session()
                ->get('credential_version', '')
        )) {
            abort(403, 'La sesión ya no es válida.');
        }
    }

    // Mostrar pantalla de cambio de contraseña.

    public function showPassword(
        Request $request,
        AccountStateService $state
    ) {

        $user = $request->user();

        if (!$user->must_change_password) {
            return redirect()->route(
                $this->nextRoute(
                    $request,
                    $user,
                    $state
                )
            );
        }

        return view('auth.change-password', [
            'user' => $user,
        ]);
    }

    // Guardar nueva contraseña.

    public function changePassword(
        Request $request,
        AccountStateService $state
    ): RedirectResponse {

        $validated = $request->validate([
            'current_password' => [
                'required',
                'string',
                'max:255',
            ],

            'password' => [
                'required',
                'string',
                'max:128',
                'confirmed',
                'different:current_password',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ], [
            'current_password.required' =>
                'Ingresa tu contraseña temporal.',

            'password.required' =>
                'Ingresa tu nueva contraseña.',

            'password.confirmed' =>
                'Las contraseñas no coinciden.',

            'password.different' =>
                'La nueva contraseña debe ser diferente a la temporal.',
        ]);

        $result = DB::transaction(function () use (
            $request,
            $validated
        ) {

            $user = User::where(
                'id',
                $request->user()->id
            )->lockForUpdate()->firstOrFail();

            $this->validateAccess($request, $user);

            $credential = Credential::where(
                'user_id',
                $user->id
            )->lockForUpdate()->firstOrFail();

            $this->validateCredential(
                $request,
                $credential
            );

            if (!$user->must_change_password) {
                abort(403, 'El cambio inicial ya fue realizado.');
            }

            if (!password_verify(
                $validated['current_password'],
                $credential->password_hash
            )) {
                throw ValidationException::withMessages([
                    'current_password' =>
                        'La contraseña temporal es incorrecta.',
                ]);
            }

            $newHash = password_hash(
                $validated['password'],
                PASSWORD_ARGON2ID,
                [
                    'memory_cost' => 65536,
                    'time_cost' => 3,
                    'threads' => 4,
                ]
            );

            $now = now();

            // Actualizar credenciales.

            $credential->password_hash = $newHash;
            $credential->algorithm = 'argon2id';
            $credential->password_updated_at = $now;
            $credential->failed_attempts = 0;
            $credential->locked_until = null;
            $credential->updated_at = $now;
            $credential->save();

            // Completar cambio obligatorio.

            $user->must_change_password = false;
            $user->updated_at = $now;
            $user->save();

            // Revocar solicitudes de recuperación anteriores.

            DB::table('password_reset_tokens')
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => $now,
                ]);

            // Revocar sesiones de API anteriores.

            DB::table('refresh_sessions')
                ->where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => $now,
                ]);

            return [
                'user' => $user,

                'credential_version' => hash_hmac(
                    'sha256',
                    $newHash,
                    config('app.key')
                ),
            ];
        });

        $request->session()->regenerate(true);

        $request->session()->put(
            'credential_version',
            $result['credential_version']
        );

        return redirect()->route(
            $this->nextRoute(
                $request,
                $result['user'],
                $state
            )
        )->with(
            'status',
            'Tu contraseña fue actualizada correctamente.'
        );
    }

    // Mostrar términos y condiciones.

    public function showTerms(
        Request $request,
        AccountStateService $state
    ) {

        $user = $request->user();

        if ($user->must_change_password) {
            return redirect()->route(
                'activation.password'
            );
        }

        if ($state->termsAccepted($user, 'TEACHER')) {
            return redirect()->route(
                $this->nextRoute(
                    $request,
                    $user,
                    $state
                )
            );
        }
$terms = $state->currentTerms('TEACHER');

        if (!$terms) {
            abort(
                503,
                'Los términos y condiciones no están disponibles.'
            );
        }

        return view('auth.terms', [
            'user' => $user,
            'terms' => $terms,
        ]);
    }

    // Registrar aceptación de términos.

    public function acceptTerms(
        Request $request,
        AccountStateService $state
    ): RedirectResponse {

        $validated = $request->validate([
            'terms_id' => [
                'required',
                'uuid',
            ],

            'accepted' => [
                'required',
                'accepted',
            ],
        ], [
            'accepted.required' =>
                'Debes aceptar los términos y condiciones.',

            'accepted.accepted' =>
                'Debes aceptar los términos para continuar.',
        ]);

        $user = DB::transaction(function () use (
            $request,
            $validated,
            $state
        ) {

            $user = User::where(
                'id',
                $request->user()->id
            )->lockForUpdate()->firstOrFail();

            $this->validateAccess($request, $user);

            $credential = Credential::where(
                'user_id',
                $user->id
            )->lockForUpdate()->firstOrFail();

            $this->validateCredential(
                $request,
                $credential
            );

            if ($user->must_change_password) {
                abort(
                    403,
                    'Primero debes cambiar tu contraseña.'
                );
            }

            $terms = $state->currentTerms('TEACHER');

            if (
                !$terms ||
                $terms->id !== $validated['terms_id']
            ) {
                throw ValidationException::withMessages([
                    'accepted' =>
                        'Los términos fueron actualizados. Revísalos nuevamente.',
                ]);
            }

            // Guardar evidencia de aceptación.

            DB::table('terms_acceptances')
                ->insertOrIgnore([
                    'id' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'terms_id' => $terms->id,
                    'accepted_at' => now(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);

            $user->terms_accepted = true;
            $user->updated_at = now();
            $user->save();

            return $user;
        });

        $request->session()->regenerate(true);

        return redirect()->route(
            $this->nextRoute(
                $request,
                $user,
                $state
            )
        )->with(
            'status',
            'Tu cuenta ha sido activada correctamente.'
        );
    }
}