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

class TaskController extends Controller
{
    private function institution(Request $request): string
    {
        $institutionId = $request->session()
            ->get('institution_id');

        abort_unless($institutionId, 403);

        return $institutionId;
    }

    private function timezone(string $institutionId): string
    {
        return DB::table('institutions')
            ->where('id', $institutionId)
            ->value('time_zone') ?: 'America/Panama';
    }

    private function taskQuery(
        Request $request,
        TeacherDataService $data
    ) {
        $institutionId = $this->institution($request);

        $assignmentIds = $data->assignments(
            $request->user()->id,
            $institutionId
        )->pluck('ta.id');

        return DB::table('tasks')
            ->where('institution_id', $institutionId)
            ->whereIn(
                'teaching_assignment_id',
                $assignmentIds
            );
    }

    private function task(
        Request $request,
        TeacherDataService $data,
        string $taskId,
        bool $lock = false
    ) {
        abort_unless(Str::isUuid($taskId), 404);

        $query = $this->taskQuery($request, $data)
            ->where('id', $taskId);

        if ($lock) {
            $query->lockForUpdate();
        }

        $task = $query->first();

        abort_unless($task, 404);

        return $task;
    }

    private function validateAccess(
        Request $request,
        WebAccessService $access
    ): void {

        $teacher = User::where(
            'id',
            $request->user()->id
        )
            ->lockForUpdate()
            ->firstOrFail();

        abort_unless(
            $access->institutions($teacher, 'TEACHER')
                ->contains(
                    'id',
                    $this->institution($request)
                ),
            403
        );
    }

    // ========================================
    // LISTADO DE TAREAS
    // ========================================

    public function index(
        Request $request,
        TeacherDataService $data
    ): View {

        $institutionId = $this->institution($request);

        $assignments = $data->academicAssignments(
            $request->user()->id,
            $institutionId
        )->keyBy('id');

        $request->validate([
            'archive' => [
                'nullable',
                Rule::in(['active', 'archived', 'all']),
            ],
        ]);

        $archive = $request->input('archive') ?? 'active';

        $query = $this->taskQuery($request, $data);

        $activeCount = (clone $query)
            ->whereNull('archived_at')
            ->count();

        $archivedCount = (clone $query)
            ->whereNotNull('archived_at')
            ->count();

        $totalCount = $activeCount + $archivedCount;

        if ($archive === 'active') {
            $query->whereNull('archived_at');
        } elseif ($archive === 'archived') {
            $query->whereNotNull('archived_at');
        }

        $tasks = $query
            ->orderByDesc('created_at')
            ->get();

        $deliveries = DB::table('task_assignments')
            ->where('institution_id', $institutionId)
            ->whereIn('task_id', $tasks->pluck('id'))
            ->get()
            ->groupBy('task_id');

        foreach ($tasks as $task) {

            $assignment = $assignments->get(
                $task->teaching_assignment_id
            );

            $records = $deliveries->get(
                $task->id,
                collect()
            );

            $task->assignment_label =
                $assignment?->label ?? 'Sin asignación';

            $task->students_count = $records->count();

            $task->submitted_count = $records
                ->where('status', 'SUBMITTED')
                ->count();

            $task->pending_count = $records
                ->where('status', 'PENDING')
                ->count();
        }

        $published = $tasks->filter(
            fn ($task) =>
                $task->publication_status === 'PUBLISHED'
                && $task->published_at
                && Carbon::parse($task->published_at)->lte(now())
        );

        return view('teacher.tasks.index', [

            'archive' => $archive,
            'activeCount' => $activeCount,
            'archivedCount' => $archivedCount,
            'totalCount' => $totalCount,
            'tasks' => $tasks,

            'publishedCount' => $published->count(),

            'draftCount' => $tasks
                ->where('publication_status', 'DRAFT')
                ->count(),

            'pendingCount' => $published
                ->sum('pending_count'),

            'timezone' => $this->timezone($institutionId),
        ]);
    }

    // ========================================
    // FORMULARIO DE CREACIÓN
    // ========================================

    public function create(
        Request $request,
        TeacherDataService $data
    ): View {

        $institutionId = $this->institution($request);

        return view('teacher.tasks.create', [
            'assignments' => $data->academicAssignments(
                $request->user()->id,
                $institutionId
            ),

            'students' => $data->students(
                $request->user()->id,
                $institutionId
            ),
        ]);
    }

    // ========================================
    // CREAR TAREA
    // ========================================

    public function store(
        Request $request,
        TeacherDataService $data,
        WebAccessService $access
    ): RedirectResponse {

        $validated = $request->validate([
            'teaching_assignment_id' => [
                'required',
                'uuid',
            ],

            'title' => [
                'required',
                'string',
                'max:200',
            ],

            'description' => [
                'required',
                'string',
                'max:5000',
            ],

            'due_at' => [
                'required',
                'date_format:Y-m-d\TH:i',
            ],

            'recipient_mode' => [
                'required',
                Rule::in(['GROUP', 'STUDENTS']),
            ],

            'student_ids' => [
                'required_if:recipient_mode,STUDENTS',
                'nullable',
                'array',
                'min:1',
            ],

            'student_ids.*' => [
                'uuid',
                'distinct',
            ],

            'action' => [
                'required',
                Rule::in(['DRAFT', 'PUBLISH']),
            ],
        ]);

        $institutionId = $this->institution($request);

        $teacherId = $request->user()->id;

        $taskId = (string) Str::uuid();

        DB::transaction(function () use (
            $request,
            $validated,
            $institutionId,
            $teacherId,
            $taskId,
            $data,
            $access
        ) {

            $this->validateAccess($request, $access);

            $assignment = $data->academicAssignments(
                $teacherId,
                $institutionId
            )->firstWhere(
                'id',
                $validated['teaching_assignment_id']
            );

            abort_unless($assignment, 403);

            $students = $data->students(
                $teacherId,
                $institutionId
            )
                ->where('group_id', $assignment->group_id)
                ->keyBy('id');

            if ($validated['recipient_mode'] === 'GROUP') {

                $selectedIds = $students->keys();

            } else {

                $selectedIds = collect(
                    $validated['student_ids'] ?? []
                );

                foreach ($selectedIds as $studentId) {

                    abort_unless(
                        $students->has($studentId),
                        403,
                        'Estudiante no autorizado.'
                    );
                }
            }

            if ($selectedIds->isEmpty()) {

                throw ValidationException::withMessages([
                    'student_ids' =>
                        'Selecciona al menos un estudiante.',
                ]);
            }

            $dueAt = Carbon::createFromFormat(
                'Y-m-d\TH:i',
                $validated['due_at'],
                $this->timezone($institutionId)
            )->utc();

            $publish = $validated['action'] === 'PUBLISH';

            if ($publish && $dueAt->lte(now())) {

                throw ValidationException::withMessages([
                    'due_at' =>
                        'La fecha de entrega debe ser futura.',
                ]);
            }

            $now = now();

            DB::table('tasks')->insert([
                'id' => $taskId,

                'institution_id' => $institutionId,

                'teaching_assignment_id' =>
                    $assignment->id,

                'title' => $validated['title'],

                'description' =>
                    $validated['description'],

                'due_at' => $dueAt,

                'publication_status' =>
                    $publish ? 'PUBLISHED' : 'DRAFT',

                'publish_at' => null,

                'published_at' =>
                    $publish ? $now : null,

                'created_by' => $teacherId,

                'created_at' => $now,

                'updated_at' => $now,
            ]);

            if ($validated['recipient_mode'] === 'GROUP') {

                DB::table('task_recipients')->insert([
                    'id' => (string) Str::uuid(),
                    'institution_id' => $institutionId,
                    'task_id' => $taskId,
                    'group_id' => $assignment->group_id,
                    'student_id' => null,
                ]);

            } else {

                foreach ($selectedIds as $studentId) {

                    DB::table('task_recipients')->insert([
                        'id' => (string) Str::uuid(),
                        'institution_id' => $institutionId,
                        'task_id' => $taskId,
                        'group_id' => null,
                        'student_id' => $studentId,
                    ]);
                }
            }

                       if ($publish) {

                $this->createAssignments(
                    $taskId,
                    $institutionId,
                    $teacherId,
                    $selectedIds
                );

                app(NotificationService::class)
                    ->task(
                        $institutionId,
                        $taskId
                    );
            }
        });

        return redirect()
            ->route('teacher.tasks.show', $taskId)
            ->with(
                'status',
                $validated['action'] === 'PUBLISH'
                    ? 'Tarea publicada correctamente.'
                    : 'Borrador guardado correctamente.'
            );
    }

    // ========================================
    // CREAR ASIGNACIONES INDIVIDUALES
    // ========================================

    private function createAssignments(
        string $taskId,
        string $institutionId,
        string $teacherId,
        $studentIds
    ): void {

        $now = now();

        foreach ($studentIds->unique() as $studentId) {

            DB::table('task_assignments')->insert([
                'id' => (string) Str::uuid(),

                'institution_id' => $institutionId,

                'task_id' => $taskId,

                'student_id' => $studentId,

                'status' => 'PENDING',

                'submitted_at' => null,

                'updated_at' => $now,

                'updated_by' => $teacherId,
            ]);
        }
    }

    // ========================================
    // DETALLE DE TAREA
    // ========================================

    public function show(
        Request $request,
        TeacherDataService $data,
        string $task
    ): View {

        $institutionId = $this->institution($request);

        $record = $this->task(
            $request,
            $data,
            $task
        );

        $assignment = $data->academicAssignments(
            $request->user()->id,
            $institutionId
        )->firstWhere(
            'id',
            $record->teaching_assignment_id
        );

        $deliveries = DB::table('task_assignments as ta')
            ->join('students as s', function ($join) {

                $join->on('s.id', '=', 'ta.student_id')
                    ->on(
                        's.institution_id',
                        '=',
                        'ta.institution_id'
                    );
            })
            ->where('ta.institution_id', $institutionId)
            ->where('ta.task_id', $record->id)
            ->select(
                'ta.*',
                's.name',
                's.last_name'
            )
            ->orderBy('s.name')
            ->get();

        $recipients = DB::table('task_recipients')
            ->where('institution_id', $institutionId)
            ->where('task_id', $record->id)
            ->get();

        $students = $data->students(
            $request->user()->id,
            $institutionId
        )->where(
            'group_id',
            $assignment->group_id
        );

        $groupRecipient = $recipients->contains(
            'group_id',
            $assignment->group_id
        );

        $recipientStudents = $groupRecipient
            ? $students
            : $students->whereIn(
                'id',
                $recipients->pluck('student_id')
            );

        return view('teacher.tasks.show', [
            'task' => $record,
            'assignment' => $assignment,
            'deliveries' => $deliveries,
            'recipientStudents' => $recipientStudents,
            'groupRecipient' => $groupRecipient,
            'timezone' => $this->timezone($institutionId),
        ]);
    }

    // ========================================
    // PUBLICAR BORRADOR
    // ========================================

    public function publish(
        Request $request,
        TeacherDataService $data,
        WebAccessService $access,
        string $task
    ): RedirectResponse {

        $institutionId = $this->institution($request);

        $teacherId = $request->user()->id;

        DB::transaction(function () use (
            $request,
            $data,
            $access,
            $task,
            $institutionId,
            $teacherId
        ) {

            $this->validateAccess($request, $access);

            $record = $this->task(
                $request,
                $data,
                $task,
                true
            );

            abort_unless(
    !$record->archived_at,
    409,
    'Restaura la tarea antes de publicarla.'
);

            abort_unless(
                $record->publication_status === 'DRAFT',
                409,
                'La tarea no está en borrador.'
            );

            if (
                !$record->due_at ||
                Carbon::parse($record->due_at)->lte(now())
            ) {

                throw ValidationException::withMessages([
                    'due_at' =>
                        'Actualiza la fecha de entrega antes de publicar.',
                ]);
            }

            $assignment = $data->academicAssignments(
                $teacherId,
                $institutionId
            )->firstWhere(
                'id',
                $record->teaching_assignment_id
            );

            abort_unless($assignment, 403);

            $students = $data->students(
                $teacherId,
                $institutionId
            )
                ->where('group_id', $assignment->group_id)
                ->keyBy('id');

            $recipients = DB::table('task_recipients')
                ->where('institution_id', $institutionId)
                ->where('task_id', $record->id)
                ->get();

            $selectedIds = collect();

            foreach ($recipients as $recipient) {

                if ($recipient->group_id) {

                    abort_unless(
                        $recipient->group_id
                            === $assignment->group_id,
                        403
                    );

                    $selectedIds = $selectedIds
                        ->merge($students->keys());

                } else {

                    if (!$students->has(
                        $recipient->student_id
                    )) {

                        throw ValidationException::withMessages([
                            'student_ids' =>
                                'Un destinatario ya no pertenece al grupo.',
                        ]);
                    }

                    $selectedIds->push(
                        $recipient->student_id
                    );
                }
            }

            $selectedIds = $selectedIds
                ->unique()
                ->values();

            if ($selectedIds->isEmpty()) {

                throw ValidationException::withMessages([
                    'student_ids' =>
                        'La tarea no tiene destinatarios activos.',
                ]);
            }

            $this->createAssignments(
                $record->id,
                $institutionId,
                $teacherId,
                $selectedIds
            );

                       DB::table('tasks')
                ->where('id', $record->id)
                ->where('institution_id', $institutionId)
                ->update([
                    'publication_status' => 'PUBLISHED',
                    'publish_at' => null,
                    'published_at' => now(),
                    'updated_at' => now(),
                ]);

            app(NotificationService::class)
                ->task(
                    $institutionId,
                    $record->id
                );

        });
        
        return redirect()
            ->route('teacher.tasks.show', $task)
            ->with(
                'status',
                'Tarea publicada correctamente.'
            );
    }

    // ========================================
    // FORMULARIO DE EDICIÓN
    // ========================================

    public function edit(
        Request $request,
        TeacherDataService $data,
        string $task
    ): View {

        $record = $this->task(
            $request,
            $data,
            $task
        );

        abort_unless(
    !$record->archived_at,
    409,
    'Restaura la tarea antes de editarla.'
);

        abort_unless(
            in_array(
                $record->publication_status,
                ['DRAFT', 'PUBLISHED'],
                true
            ),
            409
        );

        return view('teacher.tasks.edit', [
            'task' => $record,

            'timezone' => $this->timezone(
                $this->institution($request)
            ),
        ]);
    }

    // ========================================
    // ACTUALIZAR TAREA
    // ========================================

    public function update(
        Request $request,
        TeacherDataService $data,
        WebAccessService $access,
        string $task
    ): RedirectResponse {

        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:200',
            ],

            'description' => [
                'required',
                'string',
                'max:5000',
            ],

            'due_at' => [
                'required',
                'date_format:Y-m-d\TH:i',
            ],
        ]);

        $institutionId = $this->institution($request);

        DB::transaction(function () use (
            $request,
            $data,
            $access,
            $task,
            $validated,
            $institutionId
        ) {

            $this->validateAccess($request, $access);

            $record = $this->task(
                $request,
                $data,
                $task,
                true
            );

            abort_unless(
    !$record->archived_at,
    409,
    'Restaura la tarea antes de actualizarla.'
);

            abort_unless(
                in_array(
                    $record->publication_status,
                    ['DRAFT', 'PUBLISHED'],
                    true
                ),
                409
            );

            $dueAt = Carbon::createFromFormat(
                'Y-m-d\TH:i',
                $validated['due_at'],
                $this->timezone($institutionId)
            )->utc();

            DB::table('tasks')
                ->where('id', $record->id)
                ->where('institution_id', $institutionId)
                ->update([
                    'title' => $validated['title'],

                    'description' =>
                        $validated['description'],

                    'due_at' => $dueAt,

                    'updated_at' => now(),
                ]);
        });

        return redirect()
            ->route('teacher.tasks.show', $task)
            ->with(
                'status',
                'Tarea actualizada correctamente.'
            );
    }

    // ========================================
    // ACTUALIZAR CUMPLIMIENTO
    // ========================================

    public function updateDelivery(
        Request $request,
        TeacherDataService $data,
        WebAccessService $access,
        string $task,
        string $delivery
    ): RedirectResponse {

        abort_unless(Str::isUuid($delivery), 404);

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['PENDING', 'SUBMITTED']),
            ],
        ]);

        $institutionId = $this->institution($request);

        DB::transaction(function () use (
            $request,
            $data,
            $access,
            $task,
            $delivery,
            $validated,
            $institutionId
        ) {

            $this->validateAccess($request, $access);

            $record = $this->task(
                $request,
                $data,
                $task,
                true
            );

            abort_unless(
    !$record->archived_at,
    409,
    'Restaura la tarea antes de modificar sus entregas.'
);

            abort_unless(
                $record->publication_status === 'PUBLISHED'
                && $record->published_at
                && Carbon::parse($record->published_at)->lte(now()),
                409
            );

            $assignment = DB::table('task_assignments')
                ->where('id', $delivery)
                ->where('task_id', $record->id)
                ->where('institution_id', $institutionId)
                ->lockForUpdate()
                ->first();

            abort_unless($assignment, 404);

            $status = $validated['status'];

            $submittedAt = $status === 'SUBMITTED'
                ? ($assignment->submitted_at ?? now())
                : null;

            DB::table('task_assignments')
                ->where('id', $delivery)
                ->where('task_id', $record->id)
                ->where('institution_id', $institutionId)
                ->update([
                    'status' => $status,

                    'submitted_at' => $submittedAt,

                    'updated_at' => now(),

                    'updated_by' => $request->user()->id,
                ]);
        });

        return redirect()
            ->route('teacher.tasks.show', $task)
            ->with(
                'status',
                'Estado de entrega actualizado.'
            );
    }

        // ========================================
    // ARCHIVAR, RESTAURAR Y ELIMINAR BORRADOR
    // ========================================

    public function manageArchive(
        Request $request,
        TeacherDataService $data,
        WebAccessService $access,
        string $task
    ): RedirectResponse {

        $validated = $request->validate([
            'action' => [
                'required',
                Rule::in(['archive', 'restore', 'delete']),
            ],
        ]);

        $institutionId = $this->institution($request);

        $message = DB::transaction(function () use (
            $request,
            $data,
            $access,
            $task,
            $validated,
            $institutionId
        ) {

            $this->validateAccess($request, $access);

            $record = $this->task(
                $request,
                $data,
                $task,
                true
            );

            $query = DB::table('tasks')
                ->where('id', $record->id)
                ->where('institution_id', $institutionId);

            $deliveries = DB::table('task_assignments')
                ->where('institution_id', $institutionId)
                ->where('task_id', $record->id);

            if ($validated['action'] === 'archive') {

                if ($record->archived_at) {
                    return 'La tarea ya está archivada.';
                }

                if (
                    $record->publication_status !== 'PUBLISHED'
                    || !$record->published_at
                    || Carbon::parse($record->published_at)->gt(now())
                ) {

                    throw ValidationException::withMessages([
                        'action' =>
                            'Solo se pueden archivar tareas publicadas.',
                    ]);
                }

                if (
                    (clone $deliveries)
                        ->where('status', 'PENDING')
                        ->exists()
                ) {

                    throw ValidationException::withMessages([
                        'action' =>
                            'No puedes archivar una tarea con entregas pendientes.',
                    ]);
                }

                $query->update([
                    'archived_at' => now(),
                    'updated_at' => now(),
                ]);

                return 'Tarea archivada correctamente.';
            }

            if ($validated['action'] === 'restore') {

                $query->update([
                    'archived_at' => null,
                    'updated_at' => now(),
                ]);

                return 'Tarea restaurada correctamente.';
            }

            if ($validated['action'] === 'delete') {

                if (
                    $record->publication_status !== 'DRAFT'
                    || $record->published_at
                    || $deliveries->exists()
                ) {

                    throw ValidationException::withMessages([
                        'action' =>
                            'Solo puedes eliminar borradores que nunca se han publicado.',
                    ]);
                }

                DB::table('task_recipients')
                    ->where('institution_id', $institutionId)
                    ->where('task_id', $record->id)
                    ->delete();

                $query->delete();

                return 'Borrador eliminado correctamente.';
            }

            abort(422);

        });

        return redirect()
            ->route('teacher.tasks.index', [
                'archive' => $validated['action'] === 'restore'
                    ? 'archived'
                    : 'active',
            ])
            ->with('status', $message);
    }
}