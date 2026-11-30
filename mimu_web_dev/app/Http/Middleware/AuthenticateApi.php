<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AccountAccessService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApi
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $token = $request->bearerToken();

        if (!$token) {
            return $this->unauthorized();
        }

        try {
            $payload = json_decode(
                Crypt::decryptString($token),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\Throwable $e) {
            return $this->unauthorized();
        }

        if (
            !is_array($payload) ||
            ($payload['type'] ?? null) !== 'mimu_access' ||
            !is_string($payload['user_id'] ?? null) ||
            !is_string($payload['session_id'] ?? null) ||
            !Str::isUuid($payload['user_id']) ||
            !Str::isUuid($payload['session_id']) ||
            !is_int($payload['expires_at'] ?? null) ||
            $payload['expires_at'] <= now()->timestamp
        ) {
            return $this->unauthorized();
        }

        $session = DB::table('refresh_sessions')
            ->where('id', $payload['session_id'])
            ->where('user_id', $payload['user_id'])
            ->where('client_type', 'ANDROID')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (!$session) {
            return $this->unauthorized();
        }

        $user = User::find($payload['user_id']);

        if (!$user || $user->status !== 'ACTIVE') {
            return $this->unauthorized();
        }

        if (!app(AccountAccessService::class)->canAccessAndroid($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso no autorizado.',
            ], 403);
        }

        $request->setUserResolver(fn () => $user);

        $request->attributes->set(
            'api_session_id',
            $session->id
        );

        return $next($request);
    }

    private function unauthorized(): Response
    {
        return response()->json([
            'success' => false,
            'message' =>
                'Sesión inválida o expirada.',
        ], 401);
    }
}