<?php

namespace App\Http\Middleware;

use App\Models\Credential;
use App\Services\WebAccessService;
use App\Services\AccountStateService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebRole
{
    public function handle(
        Request $request,
        Closure $next,
        string $role,
        string $mode = 'ready'
    ): Response {

        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $institutionId = $request->session()
            ->get('institution_id');

        $sessionRole = $request->session()
            ->get('web_role');

        // Roles autorizados para MIMU Web.

        if (!in_array(
            $sessionRole,
            ['TEACHER', 'SCHOOL_ADMIN'],
            true
        )) {
            abort(403, 'No tienes acceso a MIMU Web.');
        }

        if ($role === 'WEB') {
            $role = $sessionRole;
        }

        $institutions = app(WebAccessService::class)
            ->institutions($user, $role);

        if (
            $sessionRole !== $role ||
            !$institutionId ||
            !$institutions->contains('id', $institutionId)
        ) {
            abort(403, 'No tienes permisos para acceder.');
        }

        // Verificar la vigencia de las credenciales.

        $credential = Credential::where(
            'user_id',
            $user->id
        )->first();

        $version = $credential
            ? hash_hmac(
                'sha256',
                $credential->password_hash,
                config('app.key')
            )
            : '';

        $sessionVersion = (string) $request->session()
            ->get('credential_version', '');

        if (
            !$credential ||
            !$sessionVersion ||
            !hash_equals($version, $sessionVersion)
        ) {

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors([
                    'email' => 'Inicia sesión nuevamente.'
                ]);
        }

        // El administrador entra directamente al panel.
        // No requiere cambio obligatorio ni términos.

        if ($sessionRole === 'SCHOOL_ADMIN') {

            if ($mode === 'activation') {
                return redirect()->route('admin.home');
            }

            return $next($request);
        }

        // Las pantallas de activación son exclusivas
        // para docentes dentro de MIMU Web.

        if ($mode === 'activation') {
            return $next($request);
        }

        $nextStep = app(AccountStateService::class)
            ->nextStep($user, 'TEACHER');

        if ($nextStep === 'CHANGE_PASSWORD') {
            return redirect()->route(
                'activation.password'
            );
        }

        if ($nextStep === 'ACCEPT_TERMS') {
            return redirect()->route(
                'activation.terms'
            );
        }

        return $next($request);
    }
}