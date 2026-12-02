<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Credential;
use App\Services\TokenService;
use App\Services\AccountAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordResetController extends Controller
{
    public function forgot(
        Request $request,
        AccountAccessService $access
    ) {

        $validated = $request->validate([
            'email' => [
                'required',
                'email',
                'max:255',
            ],
        ]);

        $user = User::whereRaw(
            'LOWER(email) = ?',
            [strtolower(trim($validated['email']))]
        )->first();

        if ($user && $access->canRecoverPassword($user)) {

            $recovery = DB::transaction(function () use (
                $user,
                $request,
                $access
            ) {

                $lockedUser = User::where(
                    'id',
                    $user->id
                )
                    ->lockForUpdate()
                    ->first();

                if (
                    !$lockedUser ||
                    !$access->canRecoverPassword($lockedUser)
                ) {
                    return null;
                }

                // Identificar la plataforma del usuario.

                $path = $access->passwordRecoveryPath(
                    $lockedUser
                );

                if (!$path) {
                    return null;
                }

                // Revocar solicitudes anteriores.

                DB::table('password_reset_tokens')
                    ->where('user_id', $lockedUser->id)
                    ->whereNull('used_at')
                    ->whereNull('revoked_at')
                    ->update([
                        'revoked_at' => now(),
                    ]);

                // Generar un token seguro.

                $token = bin2hex(random_bytes(32));

                // Guardar solamente el hash del token.

                DB::table('password_reset_tokens')->insert([

                    'id' => (string) Str::uuid(),

                    'user_id' => $lockedUser->id,

                    'token_hash' => hash(
                        'sha256',
                        $token
                    ),

                    'created_at' => now(),

                    'expires_at' => now()->addMinutes(60),

                    'used_at' => null,

                    'revoked_at' => null,

                    'request_ip' => $request->ip(),
                ]);

                return [

                    'token' => $token,

                    'path' => $path,

                    'name' => $lockedUser->name,

                    'email' => $lockedUser->email,
                ];
            });

            if ($recovery) {

                // Generar el enlace según el rol.

                // Direccion local exclusiva para el emulador Android.
                $baseUrl = config('app.url');

                if (
                    app()->environment('local') &&
                    $recovery['path'] === '/recuperar-app'
                ) {
                    $baseUrl = 'http://10.0.2.2:8001';
                }

                $link = rtrim($baseUrl,
                    '/'
                )
                    . $recovery['path']
                    . '?'
                    . http_build_query([
                        'token' => $recovery['token'],
                    ]);

                // Enviar el correo personalizado de MIMU.

                try {

                    Mail::send(

                        'emails.recuperar-contrasena',

                        [
                            'nombre' => $recovery['name'],

                            'urlRecuperacion' => $link,
                        ],

                        function ($message) use ($recovery) {

                            $message
                                ->to($recovery['email'])
                                ->subject(
                                    'Recuperación de contraseña - MIMU'
                                );
                        }
                    );

                } catch (\Throwable $e) {

                    report($e);
                }
            }
        }

        // Respuesta genérica para proteger las cuentas.

        return response()->json([

            'success' => true,

            'message' =>
                'Si el correo está registrado, recibirás '
                . 'las instrucciones para recuperar tu contraseña.',
        ]);
    }

    public function reset(
        Request $request,
        TokenService $tokens,
        AccountAccessService $access
    ) {

        // Validar token y nueva contraseña.

        $validated = $request->validate([

            'token' => [
                'required',
                'string',
                'size:64',
                'regex:/^[a-f0-9]{64}$/',
            ],

            'password' => [
                'required',
                'string',
                'max:128',
                'confirmed',

                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ]);

        return DB::transaction(function () use (
            $validated,
            $tokens,
            $access
        ) {

            $hash = hash(
                'sha256',
                $validated['token']
            );

            $reset = DB::table('password_reset_tokens')
                ->where('token_hash', $hash)
                ->first();

            if (!$reset) {

                return $this->invalidToken();
            }

            $user = User::where(
                'id',
                $reset->user_id
            )
                ->lockForUpdate()
                ->first();

            // Verificar que el token siga vigente.

            $reset = DB::table('password_reset_tokens')
                ->where('id', $reset->id)
                ->whereNull('used_at')
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (
                !$reset ||
                !$user ||
                !$access->canRecoverPassword($user)
            ) {

                return $this->invalidToken();
            }

            // Obtener las credenciales actuales.

            $credential = Credential::where(
                'user_id',
                $user->id
            )
                ->lockForUpdate()
                ->first();

            if (!$credential) {

                return $this->invalidToken();
            }

            // Impedir que se reutilice la contraseña actual.

            if (password_verify(
                $validated['password'],
                $credential->password_hash
            )) {

                return response()->json([

                    'success' => false,

                    'message' =>
                        'Debes utilizar una contraseña diferente.',

                ], 422);
            }

            // Generar el hash de la nueva contraseña.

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

            // La contraseña temporal deja de ser obligatoria.

            $user->must_change_password = false;

            $user->save();

            // Marcar el token como utilizado.

            DB::table('password_reset_tokens')
                ->where('id', $reset->id)
                ->update([
                    'used_at' => now(),
                ]);

            // Revocar cualquier otro token pendiente.

            DB::table('password_reset_tokens')
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                ]);

            // Invalidar las sesiones anteriores de la API.

            $tokens->revokeAllSessions($user->id);

            return response()->json([

                'success' => true,

                'message' =>
                    'Contraseña restablecida correctamente.',

                'next_step' => 'LOGIN',
            ]);
        });
    }

    private function invalidToken()
    {

        return response()->json([

            'success' => false,

            'message' =>
                'El enlace es inválido o ha expirado.',

        ], 422);
    }
}