<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Credential;
use App\Services\TokenService;
use App\Services\AccountAccessService;
use App\Services\AccountStateService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class AuthController extends Controller
{
    public function login(
        Request $request,
        TokenService $tokens,
        AccountAccessService $access,
        AccountStateService $state
    ): JsonResponse {

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        return DB::transaction(function () use (
            $validated,
            $request,
            $tokens,
            $access,
            $state
        ) {

            $user = User::whereRaw(
                'LOWER(email) = ?',
                [strtolower(trim($validated['email']))]
            )->lockForUpdate()->first();

            if (!$user || $user->status !== 'ACTIVE') {
                return $this->invalidCredentials();
            }

            $credential = Credential::where(
                'user_id',
                $user->id
            )->lockForUpdate()->first();

            if (!$credential) {
                return $this->invalidCredentials();
            }

            if ($credential->locked_until) {

                if (
                    Carbon::parse(
                        $credential->locked_until
                    )->isFuture()
                ) {
                    return response()->json([
                        'success' => false,
                        'message' =>
                            'Demasiados intentos. Intenta más tarde.',
                    ], 429);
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

                return $this->invalidCredentials();
            }

            if (!$access->canAccessAndroid($user)) {
                return response()->json([
                    'success' => false,
                    'message' =>
                        'Esta cuenta no tiene acceso a MIMU Android.',
                ], 403);
            }

            $credential->failed_attempts = 0;
            $credential->locked_until = null;
            $credential->last_login_at = now();
            $credential->updated_at = now();
            $credential->save();

            return response()->json([
                'success' => true,
                'message' => 'Inicio de sesión exitoso',
                'user' => $state->userData($user),
                'next_step' => $state->nextStep($user),
                'tokens' => $tokens->createSession(
                    $user,
                    $request
                ),
            ]);
        });
    }

    public function me(
        Request $request,
        AccountStateService $state
    ): JsonResponse {

        $user = $request->user();

        return response()->json([
            'success' => true,
            'message' => 'Sesión válida',
            'user' => $state->userData($user),
            'next_step' => $state->nextStep($user),
        ]);
    }

    private function invalidCredentials(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Correo o contraseña incorrectos.',
        ], 401);
    }
}