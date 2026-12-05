<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    private function availableGroups(string $institutionId)
    {
        $today = now('America/Panama')->toDateString();

        return DB::table('groups as g')
            ->join('academic_periods as ap', function ($join) {
                $join->on('ap.id', '=', 'g.academic_period_id')
                    ->on('ap.institution_id', '=', 'g.institution_id');
            })
            ->join('grade_levels as gl', function ($join) {
                $join->on('gl.id', '=', 'g.grade_id')
                    ->on('gl.institution_id', '=', 'g.institution_id');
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

        $groups = $this->availableGroups($institutionId)
            ->select('g.id')
            ->selectRaw(
                "CONCAT(gl.name, ' - ', g.name) AS name"
            )
            ->orderBy('name')
            ->get();

        $filter = $request->query('view', 'ACTIVE');

        if (!in_array($filter, ['ACTIVE', 'INACTIVE', 'ALL'], true)) {
            $filter = 'ACTIVE';
        }

        $base = DB::table('students')
            ->where('institution_id', $institutionId);

        $counts = [
            'active' => (clone $base)
                ->where('status', 'ACTIVE')->count(),

            'withdrawn' => (clone $base)
                ->where('status', 'INACTIVE')
                ->whereNotNull('withdrawn_at')->count(),

            'total' => (clone $base)->count(),
        ];

        $students = (clone $base)
            ->when($filter === 'ACTIVE', function ($query) {
                $query->where('status', 'ACTIVE');
            })
            ->when($filter === 'INACTIVE', function ($query) {
                $query->where('status', 'INACTIVE')
                    ->whereNotNull('withdrawn_at');
            })
            ->orderBy('name')
            ->get();

        foreach ($students as $student) {

            $student->age = $student->birth_date
                ? Carbon::parse($student->birth_date)->age
                : null;

            $student->group_name = DB::table('enrollments as e')
                ->join('groups as g', 'g.id', '=', 'e.group_id')
                ->join('grade_levels as gl', 'gl.id', '=', 'g.grade_id')
                ->join('academic_periods as ap',
                    'ap.id', '=', 'g.academic_period_id')
                ->where('e.student_id', $student->id)
                ->where('e.institution_id', $institutionId)
                ->where('g.institution_id', $institutionId)
                ->where('gl.institution_id', $institutionId)
                ->where('ap.institution_id', $institutionId)
                ->where('e.status', 'ACTIVE')
                ->where('g.status', 'ACTIVE')
                ->where('ap.status', 'ACTIVE')
                ->where('ap.start_date', '<=', $today)
                ->where('ap.end_date', '>=', $today)
                ->where('e.start_date', '<=', $today)
                ->where(function ($query) use ($today) {
                    $query->whereNull('e.end_date')
                        ->orWhere('e.end_date', '>=', $today);
                })
                ->orderByDesc('e.start_date')
                ->selectRaw(
                    "CONCAT(gl.name, ' - ', g.name) AS group_name"
                )
                ->first()?->group_name;
        }

        return view('admin.students.index', [
            'students' => $students,
            'groups' => $groups,
            'maxBirthDate' => $today,
            'filter' => $filter,
            'counts' => $counts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $today = now('America/Panama')->toDateString();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'birth_date' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'.$today
            ],
            'gender' => ['required', 'in:MALE,FEMALE'],
'group_id' => ['required', 'uuid'],
            'allergies' => ['nullable', 'string', 'max:255'],
            'relevant_conditions' => [
                'nullable', 'string', 'max:255'
            ],
        ], [
            'required' => 'Completa los campos obligatorios.',
'gender.required' => 'Selecciona el sexo del estudiante.',
'gender.in' => 'Selecciona Niño o Niña.',
            'birth_date.before_or_equal' =>
                'La fecha de nacimiento no puede ser futura.',
        ]);

        $institutionId = $request->session()
            ->get('institution_id');

        DB::transaction(function () use (
            $validated,
            $institutionId,
            $today
        ) {
            $group = $this->availableGroups($institutionId)
                ->where('g.id', $validated['group_id'])
                ->select('g.id')
                ->lockForUpdate()
                ->first();

            if (!$group) {
                throw ValidationException::withMessages([
                    'group_id' => 'El grupo no está disponible.',
                ]);
            }

            $studentId = (string) Str::uuid();

            $internalCode = 'EST-'
                . strtoupper(bin2hex(random_bytes(6)));

            // Registrar estudiante.

            DB::table('students')->insert([
                'id' => $studentId,
                'institution_id' => $institutionId,
                'internal_code' => $internalCode,
                'name' => trim($validated['name']),
                'last_name' => trim($validated['last_name']),
                'birth_date' => $validated['birth_date'],
'gender' => $validated['gender'],
                'allergies' => $validated['allergies'] ?? null,
                'relevant_conditions' =>
                    $validated['relevant_conditions'] ?? null,
                'status' => 'ACTIVE',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Registrar matrícula.

            DB::table('enrollments')->insert([
                'id' => (string) Str::uuid(),
                'institution_id' => $institutionId,
                'student_id' => $studentId,
                'group_id' => $group->id,
                'start_date' => $today,
                'end_date' => null,
                'status' => 'ACTIVE',
            ]);
        });

        return redirect()
            ->route('admin.students.index')
            ->with(
                'status',
                'Estudiante registrado y matriculado correctamente.'
            );
    }

    // ==========================================
    // RETIRAR ESTUDIANTE
    // ==========================================

    public function withdraw(
        Request $request,
        string $student
    ): RedirectResponse {

        abort_unless(Str::isUuid($student), 404);

        $validated = $request->validate([
            'withdrawal_reason' => [
                'required', 'string', 'max:255'
            ],
        ]);

        $institutionId = $request->session()
            ->get('institution_id');

        abort_unless($institutionId, 403);

        $today = now('America/Panama')->toDateString();

        DB::transaction(function () use (
            $student,
            $institutionId,
            $validated,
            $today
        ) {

            $record = DB::table('students')
                ->where('id', $student)
                ->where('institution_id', $institutionId)
                ->where('status', 'ACTIVE')
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            // Finalizar las matriculas activas.
            // Conservar todos los registros historicos.

            DB::table('enrollments')
                ->where('student_id', $student)
                ->where('institution_id', $institutionId)
                ->where('status', 'ACTIVE')
                ->update([
                    'status' => 'WITHDRAWN',
                    'end_date' => DB::raw(
                        'GREATEST(start_date, CURRENT_DATE)'
                    ),
                ]);

            // Desactivar las vinculaciones del estudiante.
            // No eliminar las cuentas de los tutores.

            DB::table('student_guardians')
                ->where('student_id', $student)
                ->where('institution_id', $institutionId)
                ->where('status', 'ACTIVE')
                ->update([
                    'status' => 'SUSPENDED',
                    'is_primary' => false,
                    'can_receive_notifications' => false,
                ]);

            DB::table('students')
                ->where('id', $student)
                ->where('institution_id', $institutionId)
                ->update([
                    'status' => 'INACTIVE',
                    'withdrawn_at' => now(),
                    'withdrawal_reason' =>
                        trim($validated['withdrawal_reason']),
                    'updated_at' => now(),
                ]);
        });

        return redirect()
            ->route('admin.students.index', [
                'view' => 'INACTIVE'
            ])
            ->with(
                'status',
                'Estudiante retirado correctamente. Su historial academico se conserva.'
            );
    }

    // ==========================================
    // REINCORPORAR ESTUDIANTE
    // ==========================================

    public function reinstate(
        Request $request,
        string $student
    ): RedirectResponse {

        abort_unless(Str::isUuid($student), 404);

        $validated = $request->validate([
            'group_id' => ['required', 'uuid'],
        ]);

        $institutionId = $request->session()
            ->get('institution_id');

        abort_unless($institutionId, 403);

        $today = now('America/Panama')->toDateString();

        DB::transaction(function () use (
            $student,
            $institutionId,
            $validated,
            $today
        ) {

            $record = DB::table('students')
                ->where('id', $student)
                ->where('institution_id', $institutionId)
                ->where('status', 'INACTIVE')
                ->whereNotNull('withdrawn_at')
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            $group = $this->availableGroups($institutionId)
                ->where('g.id', $validated['group_id'])
                ->select('g.id')
                ->lockForUpdate()
                ->first();

            if (!$group) {
                throw ValidationException::withMessages([
                    'group_id' => 'El grupo seleccionado no esta disponible.',
                ]);
            }

            $activeEnrollment = DB::table('enrollments')
                ->where('student_id', $student)
                ->where('institution_id', $institutionId)
                ->where('status', 'ACTIVE')
                ->exists();

            if ($activeEnrollment) {
                throw ValidationException::withMessages([
                    'group_id' => 'El estudiante ya tiene una matricula activa.',
                ]);
            }

            // Crear una nueva matricula.
            // No sobrescribir las matriculas anteriores.

            DB::table('enrollments')->insert([
                'id' => (string) Str::uuid(),
                'institution_id' => $institutionId,
                'student_id' => $student,
                'group_id' => $group->id,
                'start_date' => $today,
                'end_date' => null,
                'status' => 'ACTIVE',
            ]);

            DB::table('students')
                ->where('id', $student)
                ->where('institution_id', $institutionId)
                ->update([
                    'status' => 'ACTIVE',
                    'updated_at' => now(),
                ]);

            // Los tutores deben vincularse nuevamente
            // desde el modulo de Vinculaciones.
        });

        return redirect()
            ->route('admin.students.index')
            ->with(
                'status',
                'Estudiante reincorporado. Recuerda vincular nuevamente a sus tutores.'
            );
    }
}
