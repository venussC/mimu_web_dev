<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TokenService;
use App\Services\AccountAccessService;
use App\Services\AccountStateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class SessionController extends Controller
{
    public function refresh(
        Request $request,
        TokenService $tokens,
        AccountAccessService $access,
        AccountStateService $state
    ) {

        $validated = $request->validate([
            'refresh_token' => [
                'required',
                'string',
                'size:64',
                'regex:/^[a-f0-9]{64}$/',
            ],
        ]);

        $hash = hash(
            'sha256',
            $validated['refresh_token']
        );

        return DB::transaction(function () use (
            $request,
            $hash,
            $tokens,
            $access,
            $state
        ) {

            $session = DB::table('refresh_sessions')
                ->where('token_hash', $hash)
                ->where('client_type', 'ANDROID')
                ->first();

            if (!$session) {
                return $this->invalidSession();
            }

            $user = User::where('id', $session->user_id)
                ->lockForUpdate()
                ->first();

            $session = DB::table('refresh_sessions')
                ->where('id', $session->id)
                ->lockForUpdate()
                ->first();

            if (!$session) {
                return $this->invalidSession();
            }

            if ($session->revoked_at) {

                if ($session->replaced_session_id) {
                    $tokens->revokeFamily(
                        $session->family_id
                    );
                }

                return $this->invalidSession();
            }

            $expiresAt = Carbon::parse(
                $session->expires_at
            );

            if ($expiresAt->lessThanOrEqualTo(now())) {
                return $this->invalidSession();
            }

            if (!$user || !$access->canAccessAndroid($user)) {

                $tokens->revokeFamily(
                    $session->family_id
                );

                return $this->invalidSession();
            }

            $newTokens = $tokens->createSession(
                $user,
                $request,
                $session->family_id,
                $expiresAt
            );

            $newSessionId = DB::table('refresh_sessions')
                ->where(
                    'token_hash',
                    hash('sha256', $newTokens['refresh_token'])
                )
                ->value('id');

            DB::table('refresh_sessions')
                ->where('id', $session->id)
                ->update([
                    'last_used_at' => now(),
                    'revoked_at' => now(),
                    'replaced_session_id' => $newSessionId,
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Sesión renovada.',
                'user' => $state->userData($user),
                'next_step' => $state->nextStep($user),
                'tokens' => $newTokens,
            ]);
        });
    }

    public function logout(
        Request $request,
        TokenService $tokens
    ) {

        DB::transaction(function () use ($request, $tokens) {

            User::where('id', $request->user()->id)
                ->lockForUpdate()
                ->first();

            $session = DB::table('refresh_sessions')
                ->where(
                    'id',
                    $request->attributes->get('api_session_id')
                )
                ->where('user_id', $request->user()->id)
                ->first();

            if ($session) {
                $tokens->revokeFamily($session->family_id);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    private function invalidSession()
    {
        return response()->json([
            'success' => false,
            'message' => 'Sesión inválida o expirada.',
        ], 401);
    }
}