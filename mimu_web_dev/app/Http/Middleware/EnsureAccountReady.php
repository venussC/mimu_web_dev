<?php

namespace App\Http\Middleware;

use App\Services\AccountStateService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountReady
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no autenticado.',
            ], 401);
        }

        $state = app(AccountStateService::class);
        $nextStep = $state->nextStep($user);

        if ($nextStep !== 'HOME') {
            return response()->json([
                'success' => false,
                'message' =>
                    'Debes completar el proceso de primer ingreso.',
                'next_step' => $nextStep,
            ], 403);
        }

        return $next($request);
    }
}