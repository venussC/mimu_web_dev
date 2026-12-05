<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GuardianController extends Controller
{
    public function index(Request $request): View
    {
        $institutionId = $request->session()
            ->get('institution_id');

        $today = now('America/Panama')->toDateString();

        $guardians = DB::table('users as u')
            ->join(
                'institution_memberships as im',
                'im.user_id',
                '=',
                'u.id'
            )
            ->join('user_roles as ur', function ($join) {
                $join->on('ur.user_id', '=', 'u.id')
                    ->on(
                        'ur.institution_id',
                        '=',
                        'im.institution_id'
                    );
            })
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->where('im.institution_id', $institutionId)
            ->where('im.status', 'ACTIVE')
            ->where('im.start_date', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('im.end_date')
                    ->orWhere('im.end_date', '>=', $today);
            })
            ->where('r.code', 'PARENT_GUARDIAN')
            ->where('u.status', 'ACTIVE')
            ->whereNull('u.deleted_at')
            ->whereNull('ur.revoked_at')
            ->select(
                'u.id',
                'u.name',
                'u.last_name',
                'u.email',
                'u.phone',
                'u.must_change_password',
                'u.terms_accepted'
            )
            ->distinct()
            ->orderBy('u.name')
            ->get();

        foreach ($guardians as $guardian) {

            $guardian->active_links = DB::table('student_guardians')
                ->where('guardian_user_id', $guardian->id)
                ->where('institution_id', $institutionId)
                ->where('status', 'ACTIVE')
                ->count();

            $guardian->student_names = DB::table(
                'student_guardians as sg'
            )
                ->join(
                    'students as s',
                    's.id',
                    '=',
                    'sg.student_id'
                )
                ->where('sg.guardian_user_id', $guardian->id)
                ->where('sg.institution_id', $institutionId)
                ->where('s.institution_id', $institutionId)
                ->where('sg.status', 'ACTIVE')
                ->where('s.status', 'ACTIVE')
                ->selectRaw(
                    "CONCAT(s.name, ' ', s.last_name) AS full_name"
                )
                ->pluck('full_name')
                ->implode(', ');
        }

        return view('admin.guardians.index', [
            'guardians' => $guardians,
        ]);
    }

    public function store(
        Request $request
    ): RedirectResponse {

        $request->merge([
            'email' => strtolower(
                trim((string) $request->input('email'))
            ),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ], [
            'required' => 'Completa todos los campos obligatorios.',
            'email.email' => 'Escribe un correo válido.',
        ]);

        $institutionId = $request->session()
            ->get('institution_id');

        $adminId = $request->user()->id;

        // Contraseña temporal generada automáticamente.
        $temporaryPassword = 'Mm!'
            . bin2hex(random_bytes(12))
            . '9';

        try {

            DB::transaction(function () use (
                $validated,
                $institutionId,
                $adminId,
                $temporaryPassword
            ) {

                $existingUser = DB::table('users')
                    ->whereNull('deleted_at')
                    ->whereRaw(
                        'LOWER(email) = ?',
                        [$validated['email']]
                    )
                    ->exists();

                if ($existingUser) {
                    throw ValidationException::withMessages([
                        'email' => 'Este correo ya está registrado.',
                    ]);
                }

                $roleId = DB::table('roles')
                    ->where('code', 'PARENT_GUARDIAN')
                    ->value('id');

                if (!$roleId) {
                    throw new \RuntimeException(
                        'No existe el rol PARENT_GUARDIAN.'
                    );
                }

                $userId = (string) Str::uuid();

                $now = now();

                // 1. Crear el usuario.

                DB::table('users')->insert([
                    'id' => $userId,
                    'name' => trim($validated['name']),
                    'last_name' => trim($validated['last_name']),
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'status' => 'ACTIVE',
                    'must_change_password' => true,
                    'terms_accepted' => false,
                    'preferred_language' => 'es',
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ]);

                // 2. Crear la credencial temporal.

                DB::table('credentials')->insert([
                    'user_id' => $userId,
                    'password_hash' => password_hash(
                        $temporaryPassword,
                        PASSWORD_ARGON2ID,
                        [
                            'memory_cost' => 65536,
                            'time_cost' => 3,
                            'threads' => 4,
                        ]
                    ),
                    'algorithm' => 'argon2id',
                    'password_updated_at' => $now,
                    'last_login_at' => null,
                    'failed_attempts' => 0,
                    'locked_until' => null,
                    'updated_at' => $now,
                ]);

                // 3. Asignar el rol de tutor.

                DB::table('user_roles')->insert([
                    'id' => (string) Str::uuid(),
                    'user_id' => $userId,
                    'role_id' => $roleId,
                    'institution_id' => $institutionId,
                    'assigned_by' => $adminId,
                    'assigned_at' => $now,
                    'revoked_at' => null,
                ]);

                // 4. Registrar la membresía institucional.

                DB::table('institution_memberships')->insert([
                    'id' => (string) Str::uuid(),
                    'institution_id' => $institutionId,
                    'user_id' => $userId,
                    'status' => 'ACTIVE',
                    'start_date' => now('America/Panama')
                        ->toDateString(),
                    'end_date' => null,
                    'created_at' => $now,
                ]);
            });

        } catch (\Illuminate\Database\QueryException $e) {

            if ((string) $e->getCode() === '23505') {
                return back()
                    ->withErrors([
                        'email' => 'La cuenta ya existe o hay un registro duplicado.',
                    ])
                    ->withInput();
            }

            throw $e;
        }

        // Enviar las credenciales después de guardar la cuenta.

        try {

            Mail::send(
    'emails.bienvenida-padre',

    [
        'nombre' => $validated['name'],
        'correo' => $validated['email'],
        'contrasenaTemporal' => $temporaryPassword,
    ],

    function ($message) use ($validated) {

        $message->to($validated['email'])
            ->subject('¡Bienvenido a MIMU! - Tus credenciales de acceso');
    }
);

        } catch (\Throwable $e) {

            report($e);

            return redirect()
                ->route('admin.guardians.index')
                ->with(
                    'status',
                    'Cuenta creada, pero no se pudo enviar el correo. '
                    . 'Será necesario restablecer sus credenciales.'
                );
        }

        $message = config('mail.default') === 'log'
            ? 'Cuenta creada correctamente. Correo generado en el registro de desarrollo.'
            : 'Cuenta creada correctamente. Credenciales enviadas al correo.';

        return redirect()
            ->route('admin.guardians.index')
            ->with('status', $message);
    }

    public function destroy(
        Request $request,
        string $guardian
    ): RedirectResponse {

        abort_unless(Str::isUuid($guardian), 404);

        $institutionId = $request->session()->get('institution_id');

        abort_unless($institutionId, 403);

        abort_unless(
            app(\App\Services\WebAccessService::class)
                ->institutions($request->user(), 'SCHOOL_ADMIN')
                ->contains('id', $institutionId),
            403
        );

        DB::transaction(function () use ($guardian, $institutionId) {

            $user = DB::table('users')
                ->where('id', $guardian)
                ->whereNull('deleted_at')
                ->where('status', 'ACTIVE')
                ->lockForUpdate()
                ->first();

            abort_unless($user, 404);

            $roles = DB::table('user_roles as ur')
                ->join('roles as r', 'r.id', '=', 'ur.role_id')
                ->where('ur.user_id', $guardian)
                ->whereNull('ur.revoked_at')
                ->select('ur.institution_id', 'r.code')
                ->get();

            $authorized = $roles->contains(function ($role) use ($institutionId) {
                return $role->code === 'PARENT_GUARDIAN'
                    && $role->institution_id === $institutionId;
            });

            abort_unless($authorized, 404);

            $membership = DB::table('institution_memberships')
                ->where('user_id', $guardian)
                ->where('institution_id', $institutionId)
                ->where('status', 'ACTIVE')
                ->exists();

            abort_unless($membership, 404);

            // No eliminar cuentas compartidas con otras instituciones
            // ni cuentas que tengan otros roles.

            $otherRoles = $roles->contains(function ($role) use ($institutionId) {
                return $role->code !== 'PARENT_GUARDIAN'
                    || $role->institution_id !== $institutionId;
            });

            $otherMemberships = DB::table('institution_memberships')
                ->where('user_id', $guardian)
                ->where('institution_id', '!=', $institutionId)
                ->whereIn('status', ['ACTIVE', 'PENDING', 'SUSPENDED'])
                ->exists();

            if ($otherRoles || $otherMemberships) {
                throw ValidationException::withMessages([
                    'guardian' => 'La cuenta tiene otros roles o instituciones asociados.',
                ]);
            }

            $activeLinks = DB::table('student_guardians')
                ->where('guardian_user_id', $guardian)
                ->where('status', 'ACTIVE')
                ->exists();

            if ($activeLinks) {
                throw ValidationException::withMessages([
                    'guardian' => 'Antes de eliminar este tutor debes desvincularlo de todos sus estudiantes.',
                ]);
            }

            $now = now();

            // Revocar sesiones de Android.

            app(\App\Services\TokenService::class)
                ->revokeAllSessions($guardian);

            // Eliminar solicitudes de recuperacion de la cuenta anterior.

            DB::table('password_reset_tokens')
                ->where('user_id', $guardian)
                ->delete();

            // Revocar el rol institucional.

            DB::table('user_roles')
                ->where('user_id', $guardian)
                ->where('institution_id', $institutionId)
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => $now,
                ]);

            // Desactivar la membresia.

            DB::table('institution_memberships')
                ->where('user_id', $guardian)
                ->where('institution_id', $institutionId)
                ->update([
                    'status' => 'SUSPENDED',
                ]);

            // Conservar la cuenta historica y liberar su correo.

            DB::table('users')
                ->where('id', $guardian)
                ->update([
                    'status' => 'DEACTIVATED',
                    'deleted_at' => $now,
                    'updated_at' => $now,
                ]);
        });

        return redirect()
            ->route('admin.guardians.index')
            ->with(
                'status',
                'Cuenta eliminada correctamente. El correo puede utilizarse nuevamente.'
            );
    }
}
