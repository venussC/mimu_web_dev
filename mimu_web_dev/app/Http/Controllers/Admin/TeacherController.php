<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TeacherController extends Controller
{
    private function availableGroups(string $institutionId)
    {
        $today = now('America/Panama')->toDateString();

        return DB::table('groups as g')
            ->join('grade_levels as gl', function ($join) {
                $join->on('gl.id', '=', 'g.grade_id')
                    ->on('gl.institution_id', '=', 'g.institution_id');
            })
            ->join('academic_periods as ap', function ($join) {
                $join->on('ap.id', '=', 'g.academic_period_id')
                    ->on('ap.institution_id', '=', 'g.institution_id');
            })
            ->where('g.institution_id', $institutionId)
            ->where('g.status', 'ACTIVE')
            ->where('ap.status', 'ACTIVE')
            ->where('ap.start_date', '<=', $today)
            ->where('ap.end_date', '>=', $today);
    }

    public function index(Request $request): View
    {
        $institutionId = $request->session()
            ->get('institution_id');

        $today = now('America/Panama')->toDateString();

        $teachers = DB::table('users as u')
            ->join('institution_memberships as im',
                'im.user_id', '=', 'u.id')
            ->join('user_roles as ur', function ($join) {
                $join->on('ur.user_id', '=', 'u.id')
                    ->on('ur.institution_id', '=', 'im.institution_id');
            })
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->where('im.institution_id', $institutionId)
            ->where('im.status', 'ACTIVE')
            ->where('im.start_date', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('im.end_date')
                    ->orWhere('im.end_date', '>=', $today);
            })
            ->where('r.code', 'TEACHER')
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

        foreach ($teachers as $teacher) {

            $teacher->assignments = $this
                ->availableGroups($institutionId)
                ->join('teaching_assignments as ta', function ($join) {
                    $join->on('ta.group_id', '=', 'g.id')
                        ->on('ta.institution_id', '=', 'g.institution_id')
                        ->on('ta.academic_period_id', '=', 'ap.id');
                })
                ->leftJoin('subjects as s', function ($join) {
                    $join->on('s.id', '=', 'ta.subject_id')
                        ->on('s.institution_id', '=', 'ta.institution_id');
                })
                ->where('ta.teacher_user_id', $teacher->id)
                ->selectRaw(
                    "CONCAT(gl.name, ' - ', g.name) AS group_name"
                )
                ->selectRaw(
                    "COALESCE(s.name, 'General') AS subject_name"
                )
                ->orderBy('group_name')
                ->get();
        }

        $groups = $this->availableGroups($institutionId)
            ->select('g.id')
            ->selectRaw(
                "CONCAT(gl.name, ' - ', g.name) AS name"
            )
            ->orderBy('gl.sort_order')
            ->get();

        $subjects = DB::table('subjects')
            ->where('institution_id', $institutionId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.teachers.index', [
            'teachers' => $teachers,
            'groups' => $groups,
            'subjects' => $subjects,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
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
            'assignments' => ['required', 'array', 'min:1', 'max:30'],
            'assignments.*.group_id' => ['required', 'uuid'],
            'assignments.*.subject_id' => ['required', 'uuid'],
        ], [
            'required' => 'Completa todos los campos obligatorios.',
        ]);

        $institutionId = $request->session()
            ->get('institution_id');

        $adminId = $request->user()->id;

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
                    ->whereRaw('LOWER(email) = ?', [
                        $validated['email']
                    ])
                    ->exists();

                if ($existingUser) {
                    throw ValidationException::withMessages([
                        'email' => 'Este correo ya está registrado.',
                    ]);
                }

                $roleId = DB::table('roles')
                    ->where('code', 'TEACHER')
                    ->value('id');

                if (!$roleId) {
                    throw new \RuntimeException(
                        'No existe el rol TEACHER.'
                    );
                }

                $userId = (string) Str::uuid();

                $now = now();

                // 1. Registrar usuario docente.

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

                // 2. Guardar contraseña temporal cifrada mediante hash.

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

                // 3. Registrar membresía institucional.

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

                // 4. Asignar rol TEACHER.

                DB::table('user_roles')->insert([
                    'id' => (string) Str::uuid(),
                    'user_id' => $userId,
                    'role_id' => $roleId,
                    'institution_id' => $institutionId,
                    'assigned_by' => $adminId,
                    'assigned_at' => $now,
                    'revoked_at' => null,
                ]);

                // 5. Registrar grupos y materias.

                $registeredAssignments = [];

                foreach ($validated['assignments'] as $assignment) {

                    $group = $this
                        ->availableGroups($institutionId)
                        ->where('g.id', $assignment['group_id'])
                        ->select('g.id', 'g.academic_period_id')
                        ->lockForUpdate()
                        ->first();

                    if (!$group) {
                        throw ValidationException::withMessages([
                            'assignments' =>
                                'Uno de los grupos no está disponible.',
                        ]);
                    }

                    $subject = DB::table('subjects')
                        ->where('id', $assignment['subject_id'])
                        ->where('institution_id', $institutionId)
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->first();

                    if (!$subject) {
                        throw ValidationException::withMessages([
                            'assignments' =>
                                'Una de las materias no está disponible.',
                        ]);
                    }

                    $key = $group->id . ':' . $subject->id;

                    if (isset($registeredAssignments[$key])) {
                        throw ValidationException::withMessages([
                            'assignments' =>
                                'No puedes repetir un grupo y materia.',
                        ]);
                    }

                    $registeredAssignments[$key] = true;

                    DB::table('teaching_assignments')->insert([
                        'id' => (string) Str::uuid(),
                        'institution_id' => $institutionId,
                        'teacher_user_id' => $userId,
                        'group_id' => $group->id,
                        'subject_id' => $subject->id,
                        'academic_period_id' =>
                            $group->academic_period_id,
                        'created_at' => $now,
                    ]);
                }
            });

        } catch (\Illuminate\Database\QueryException $e) {

            if ((string) $e->getCode() === '23505') {
                return back()
                    ->withErrors([
                        'email' => 'Existe un registro duplicado.',
                    ])
                    ->withInput();
            }

            throw $e;
        }

        // Preparar correo de bienvenida.

        try {

            Mail::send(
    'emails.bienvenida-docente',

    [
        'nombre' => $validated['name'],
        'correo' => $validated['email'],
        'contrasenaTemporal' => $temporaryPassword,
        'urlPortal' => rtrim(config('app.url'), '/') . '/login',
    ],

    function ($message) use ($validated) {

        $message->to($validated['email'])
            ->subject('¡Bienvenido a MIMU! - Portal docente');
    }
);

        } catch (\Throwable $e) {

            report($e);

            return redirect()
                ->route('admin.teachers.index')
                ->with(
                    'status',
                    'Cuenta creada, pero no se pudo enviar el correo.'
                );
        }

        $message = config('mail.default') === 'log'
            ? 'Docente registrado. Correo generado en el registro de desarrollo.'
            : 'Docente registrado y credenciales enviadas al correo.';

        return redirect()
            ->route('admin.teachers.index')
            ->with('status', $message);
    }
}