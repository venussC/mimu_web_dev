<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Credential;
use App\Services\TokenService;
use App\Services\AccountStateService;
use App\Services\AccountAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public function change(
        Request $request,
        TokenService $tokens,
        AccountStateService $state,
        AccountAccessService $access
    ) {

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
        ]);

        return DB::transaction(function () use (
            $request,
            $validated,
            $tokens,
            $state,
            $access
        ) {

            $user = User::where('id', $request->user()->id)
                ->lockForUpdate()
                ->first();

            if (!$user || !$access->canAccessAndroid($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Acceso no autorizado.',
                ], 403);
            }

            $sessionValid = DB::table('refresh_sessions')
                ->where(
                    'id',
                    $request->attributes->get('api_session_id')
                )
                ->where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->exists();

            if (!$sessionValid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesión inválida o expirada.',
                ], 401);
            }

            $credential = Credential::where(
                'user_id',
                $user->id
            )->lockForUpdate()->first();

            if (
                !$credential ||
                !password_verify(
                    $validated['current_password'],
                    $credential->password_hash
                )
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'La contraseña actual es incorrecta.',
                ], 422);
            }

            $credential->password_hash = password_hash(
                $validated['password'],
                PASSWORD_ARGON2ID,
                [
                    'memory_cost' => 65536,
                    'time_cost' => 3,
                    'threads' => 4,
                ]
            );

            $credential->algorithm = 'argon2id';
            $credential->password_updated_at = now();
            $credential->failed_attempts = 0;
            $credential->locked_until = null;
            $credential->updated_at = now();

            $credential->save();

            $user->must_change_password = false;
            $user->save();

            DB::table('password_reset_tokens')
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                ]);

            $tokens->revokeAllSessions($user->id);

            $newTokens = $tokens->createSession(
                $user,
                $request
            );

            return response()->json([
                'success' => true,
                'message' =>
                    'Contraseña actualizada correctamente.',
                'user' => $state->userData($user),
                'next_step' => $state->nextStep($user),
                'tokens' => $newTokens,
            ]);
        });
    }
}