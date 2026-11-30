<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountStateService;
use App\Services\AccountAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TermsController extends Controller
{
    public function show(AccountStateService $state)
    {
        $terms = $state->currentTerms(
            'PARENT_GUARDIAN'
        );

        if (!$terms) {
            return response()->json([
                'success' => false,
                'message' => 'No hay términos disponibles.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'terms' => [
                'id' => $terms->id,
                'version' => $terms->version,
                'title' => $terms->title,
                'content' => $terms->content,
                'language' => $terms->language,
            ],
        ]);
    }

    public function accept(
        Request $request,
        AccountStateService $state,
        AccountAccessService $access
    ) {

        $validated = $request->validate([
            'terms_id' => ['required', 'uuid'],
            'accepted' => ['required', 'accepted'],
        ]);

        return DB::transaction(function () use (
            $request,
            $validated,
            $state,
            $access
        ) {

            $user = User::where(
                'id',
                $request->user()->id
            )->lockForUpdate()->first();

            if (!$user || !$access->canAccessAndroid($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Acceso no autorizado.',
                ], 403);
            }

            // Confirmar que la sesión continúa vigente.

            $validSession = DB::table('refresh_sessions')
                ->where(
                    'id',
                    $request->attributes->get('api_session_id')
                )
                ->where('user_id', $user->id)
                ->where('client_type', 'ANDROID')
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->exists();

            if (!$validSession) {
                return response()->json([
                    'success' => false,
                    'message' => 'La sesión ya no es válida.',
                ], 401);
            }

            if ($user->must_change_password) {
                return response()->json([
                    'success' => false,
                    'message' =>
                        'Primero debes cambiar tu contraseña.',
                    'next_step' => 'CHANGE_PASSWORD',
                ], 403);
            }

            // Consultar únicamente términos de tutores.

            $terms = $state->currentTerms(
                'PARENT_GUARDIAN'
            );

            if (
                !$terms ||
                $terms->id !== $validated['terms_id']
            ) {
                return response()->json([
                    'success' => false,
                    'message' =>
                        'Debes consultar la versión vigente.',
                ], 409);
            }

            // Registrar evidencia de aceptación.

            DB::table('terms_acceptances')->insertOrIgnore([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'terms_id' => $terms->id,
                'accepted_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $user->terms_accepted = true;
            $user->save();

            return response()->json([
                'success' => true,
                'message' =>
                    'Términos aceptados correctamente.',
                'user' => $state->userData($user),
                'next_step' => $state->nextStep(
                    $user,
                    'PARENT_GUARDIAN'
                ),
            ]);
        });
    }
}