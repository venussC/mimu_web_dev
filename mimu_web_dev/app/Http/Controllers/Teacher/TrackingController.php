<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\TeacherDataService;
use App\Services\WebAccessService;
use App\Services\NotificationService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class TrackingController extends Controller
{
    private const ATTENDANCE = [
        'PRESENT' => 'Presente',
        'LATE' => 'Tarde',
        'ABSENT' => 'Ausente',
    ];

    private const MEALS = [
        'GOOD' => 'Bien',
        'FAIR' => 'Regular',
        'DID_NOT_EAT' => 'No comió',
    ];

    private const MOODS = [
        'HAPPY' => [
            'emoji' => '😀',
            'label' => 'Feliz',
        ],
        'CHEERFUL' => [
            'emoji' => '🙂',
            'label' => 'Contento',
        ],
        'SAD' => [
            'emoji' => '😟',
            'label' => 'Triste',
        ],
        'ANGRY' => [
            'emoji' => '😠',
            'label' => 'Enojado',
        ],
    ];

    // Mostrar los registros del día.

    public function create(
        Request $request,
        TeacherDataService $data
    ): View {

        $teacher = $request->user();

        $institutionId = $request->session()
            ->get('institution_id');

        abort_unless($institutionId, 403);

        $validated = $request->validate([
            'group_id' => ['nullable', 'uuid'],
        ]);

        $groups = $data->groups(
            $teacher->id,
            $institutionId
        );

        $selectedGroup = $validated['group_id']
            ?? $groups->first()?->id;

        if ($selectedGroup) {

            abort_unless(
                $groups->contains('id', $selectedGroup),
                403,
                'No tienes acceso a este grupo.'
            );
        }

        $students = $data->students(
            $teacher->id,
            $institutionId
        )
            ->where('group_id', $selectedGroup)
            ->values();

        $today = $data->today($institutionId);

        $studentIds = $students->pluck('id');

        $attendance = DB::table('attendance_records')
            ->where('institution_id', $institutionId)
            ->where('group_id', $selectedGroup)
            ->where('record_date', $today)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->keyBy('student_id');

        $tracking = DB::table('daily_tracking')
            ->where('institution_id', $institutionId)
            ->where('group_id', $selectedGroup)
            ->where('record_date', $today)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->keyBy('student_id');

        return view('teacher.tracking.create', [
            'groups' => $groups,

            'selectedGroup' => $selectedGroup,

            'today' => $today,

            'todayLabel' => ucfirst(
                Carbon::parse($today)
                    ->locale('es')
                    ->translatedFormat('l, j \d\e F \d\e Y')
            ),

            'students' => $students,

            'attendance' => $attendance,

            'tracking' => $tracking,

            'attendanceOptions' => self::ATTENDANCE,

            'mealOptions' => self::MEALS,

            'moodOptions' => self::MOODS,
        ]);
    }

    // Guardar o actualizar los registros del día.

    public function store(
        Request $request,
        TeacherDataService $data,
        WebAccessService $access
    ): RedirectResponse {

        $teacherId = $request->user()->id;

        $institutionId = $request->session()
            ->get('institution_id');

        abort_unless($institutionId, 403);

        $validated = $request->validate([

            'group_id' => [
                'required',
                'uuid',
            ],

            'record_date' => [
                'required',
                'date_format:Y-m-d',
            ],

            'attendance' => [
                'required',
                'array',
                'min:1',
            ],

            'attendance.*' => [
                'required',
                Rule::in(array_keys(self::ATTENDANCE)),
            ],

            'meal' => [
                'nullable',
                'array',
            ],

            'meal.*' => [
                'nullable',
                Rule::in(array_keys(self::MEALS)),
            ],

            'mood' => [
                'nullable',
                'array',
            ],

            'mood.*' => [
                'nullable',
                Rule::in(array_keys(self::MOODS)),
            ],

            'notes' => [
                'nullable',
                'array',
            ],

            'notes.*' => [
                'nullable',
                'string',
                'max:1000',
            ],

        ], [

            'attendance.required' =>
                'Selecciona la asistencia de los estudiantes.',

            'attendance.*.in' =>
                'Selecciona un estado de asistencia válido.',

            'notes.*.max' =>
                'Las observaciones no pueden superar los 1000 caracteres.',

        ]);

        $groupId = $validated['group_id'];

        DB::transaction(function () use (
            $validated,
            $teacherId,
            $institutionId,
            $groupId,
            $data,
            $access
        ) {

            $teacher = User::where('id', $teacherId)
                ->lockForUpdate()
                ->firstOrFail();

            // Confirmar que el docente mantiene acceso.

            abort_unless(
                $access->institutions($teacher, 'TEACHER')
                    ->contains('id', $institutionId),
                403
            );

            $today = $data->today($institutionId);

            if ($validated['record_date'] !== $today) {

                throw ValidationException::withMessages([
                    'record_date' =>
                        'La fecha cambió. Recarga la página antes de registrar.',
                ]);
            }

            $groups = $data->groups(
                $teacherId,
                $institutionId
            );

            abort_unless(
                $groups->contains('id', $groupId),
                403,
                'No tienes acceso a este grupo.'
            );

            // Obtener estudiantes autorizados.

            $students = $data->students(
                $teacherId,
                $institutionId
            )
                ->where('group_id', $groupId)
                ->keyBy('id');

            // Rechazar estudiantes ajenos al grupo.

            foreach ([
                'attendance',
                'meal',
                'mood',
                'notes',
            ] as $field) {

                foreach (
                    array_keys($validated[$field] ?? [])
                    as $studentId
                ) {

                    abort_unless(
                        $students->has($studentId),
                        403,
                        'Estudiante no autorizado.'
                    );
                }
            }

            // Validar que todos tengan asistencia.

            foreach ($students as $student) {

                $studentId = $student->id;

                $attendanceStatus =
                    $validated['attendance'][$studentId]
                    ?? null;

                if (!$attendanceStatus) {

                    throw ValidationException::withMessages([
                        'attendance.' . $studentId =>
                            'Registra la asistencia de '
                            . $student->name . '.',
                    ]);
                }

                if ($attendanceStatus !== 'ABSENT') {

                    if (empty(
                        $validated['meal'][$studentId]
                    )) {

                        throw ValidationException::withMessages([
                            'meal.' . $studentId =>
                                'Registra la alimentación de '
                                . $student->name . '.',
                        ]);
                    }

                    if (empty(
                        $validated['mood'][$studentId]
                    )) {

                        throw ValidationException::withMessages([
                            'mood.' . $studentId =>
                                'Registra el estado de ánimo de '
                                . $student->name . '.',
                        ]);
                    }
                }
            }

            // Bloquear estudiantes en orden estable para
            // evitar escrituras simultáneas conflictivas.

            DB::table('students')
                ->where('institution_id', $institutionId)
                ->whereIn('id', $students->keys()->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $now = now();

            foreach ($students as $student) {

                $studentId = $student->id;

                $attendanceStatus =
                    $validated['attendance'][$studentId];

                $mealStatus =
                    $validated['meal'][$studentId] ?? null;

                $moodStatus =
                    $validated['mood'][$studentId] ?? null;

                $notes =
                    $validated['notes'][$studentId] ?? null;

                // Un estudiante ausente no tiene
                // alimentación ni ánimo registrado.

                if ($attendanceStatus === 'ABSENT') {

                    $mealStatus = null;
                    $moodStatus = null;
                }

                $identity = [
                    'student_id' => $studentId,
                    'record_date' => $today,
                ];

                // Comprobar que no exista un registro
                // del día perteneciente a otro grupo.

                foreach ([
                    'attendance_records',
                    'daily_tracking',
                ] as $table) {

                    $existing = DB::table($table)
                        ->where($identity)
                        ->lockForUpdate()
                        ->first();

                    if (
                        $existing &&
                        (
                            $existing->institution_id !== $institutionId ||
                            $existing->group_id !== $groupId
                        )
                    ) {

                        throw ValidationException::withMessages([
                            'group_id' =>
                                'Existe un registro del día en otro grupo. Contacta al administrador.',
                        ]);
                    }
                }

                // Guardar asistencia.

                DB::table('attendance_records')->upsert([

                    array_merge($identity, [
                        'id' => (string) Str::uuid(),
                        'institution_id' => $institutionId,
                        'group_id' => $groupId,
                        'status' => $attendanceStatus,
                        'recorded_by' => $teacherId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]),

                ], [
                    'student_id',
                    'record_date',
                ], [
                    'status',
                    'recorded_by',
                    'updated_at',
                ]);

                // Guardar alimentación, ánimo
                // y observaciones.

                DB::table('daily_tracking')->upsert([

                    array_merge($identity, [
                        'id' => (string) Str::uuid(),
                        'institution_id' => $institutionId,
                        'group_id' => $groupId,
                        'meal_status' => $mealStatus,
                        'mood_status' => $moodStatus,
                        'notes' => $notes,
                        'recorded_by' => $teacherId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]),

                ], [
                    'student_id',
                    'record_date',
                               ], [
                    'meal_status',
                    'mood_status',
                    'notes',
                    'recorded_by',
                    'updated_at',
                ]);

                app(NotificationService::class)
                    ->tracking(
                        $institutionId,
                        $studentId,
                        $today
                    );

            }
        });

        return redirect()
            ->route('teacher.tracking.create', [
                'group_id' => $groupId,
            ])
            ->with(
                'status',
                'El seguimiento diario se guardó correctamente.'
            );
    }
}