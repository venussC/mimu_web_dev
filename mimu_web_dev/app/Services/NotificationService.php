<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationService
{
    public function __construct(
        private AccountAccessService $access,
        private StudentAccessService $students,
        private SchoolDataService $school
    ) {}

    public function communication(
        string $institutionId,
        string $module,
        string $entityId
    ): void {

        $config = match ($module) {

            'avisos' => [
                'announcements',
                'ANNOUNCEMENT_PUBLISHED',
                'announcement',
                'Nuevo aviso escolar'
            ],

            'calendario' => [
                'events',
                'EVENT_PUBLISHED',
                'event',
                'Nuevo evento escolar'
            ],

            'mensajes' => [
                'messages',
                'MESSAGE_PUBLISHED',
                'message',
                'Nuevo mensaje recibido'
            ],

            default => throw new \InvalidArgumentException(
                'Modulo de notificacion no valido.'
            ),

        };

        [
            $table,
            $notificationType,
            $entityType,
            $notificationTitle
        ] = $config;

        $item = DB::table($table)

            ->where('institution_id', $institutionId)

            ->where('id', $entityId)

            ->where('publication_status', 'PUBLISHED')

            ->lockForUpdate()

            ->first();

        if (!$item) {
            return;
        }

        $guardianIds = DB::table('student_guardians')

            ->where('institution_id', $institutionId)

            ->where('status', 'ACTIVE')

            ->where('can_receive_notifications', true)

            ->distinct()

            ->pluck('guardian_user_id');

        $guardians = User::query()

            ->whereIn('id', $guardianIds)

            ->where('status', 'ACTIVE')

            ->get();

        foreach ($guardians as $guardian) {

            if (!$this->access

                ->activeInstitutionIds($guardian)

                ->contains($institutionId)) {

                continue;
            }

            $students = $this->students

                ->query($guardian)

                ->where(
                    's.institution_id',
                    $institutionId
                )

                ->where(
                    'sg.can_receive_notifications',
                    true
                )

                ->distinct()

                ->get();

            foreach ($students as $student) {

                $authorized = $this->school

                    ->communications(
                        $guardian,
                        $student,
                        $table
                    )

                    ->where('c.id', $entityId)

                    ->exists();

                if (!$authorized) {
                    continue;
                }

                $this->createNotification(

                    $institutionId,

                    $guardian->id,

                    $notificationType,

                    $notificationTitle,

                    $item->title,

                    $entityType,

                    $entityId

                );

                break;
            }
        }
    }


    // ========================================
    // NOTIFICACIONES DE TAREAS
    // ========================================

    public function task(
        string $institutionId,
        string $taskId
    ): void {

        $task = DB::table('tasks')

            ->where('institution_id', $institutionId)

            ->where('id', $taskId)

            ->where('publication_status', 'PUBLISHED')

            ->whereNotNull('published_at')

            ->where('published_at', '<=', now())

            ->lockForUpdate()

            ->first();

        if (!$task) {
            return;
        }

        $studentIds = DB::table('task_assignments')

            ->where('institution_id', $institutionId)

            ->where('task_id', $taskId)

            ->distinct()

            ->pluck('student_id');

        foreach ($studentIds as $studentId) {

            $this->notifyStudentGuardians(

                $institutionId,

                $studentId,

                'TASK_PUBLISHED',

                'Nueva tarea asignada',

                $task->title,

                'task',

                $taskId

            );
        }
    }

    // ========================================
    // NOTIFICACIONES DE CALIFICACIONES
    // ========================================

    public function grade(
        string $institutionId,
        string $gradeId
    ): void {

        $grade = DB::table('grade_records')

            ->where('institution_id', $institutionId)

            ->where('id', $gradeId)

            ->whereNotNull('published_at')

            ->where('published_at', '<=', now())

            ->lockForUpdate()

            ->first();

        if (!$grade) {
            return;
        }

        $this->notifyStudentGuardians(

            $institutionId,

            $grade->student_id,

            'GRADE_PUBLISHED',

            'Nueva calificación disponible',

            'Ya puedes consultar una nueva calificación.',

            'grade',

            $gradeId

        );
    }

    // ========================================
    // NOTIFICACIONES DE SEGUIMIENTO DIARIO
    // ========================================

    public function tracking(
        string $institutionId,
        string $studentId,
        string $date
    ): void {

        $record = DB::table('daily_tracking')

            ->where('institution_id', $institutionId)

            ->where('student_id', $studentId)

            ->where('record_date', $date)

            ->lockForUpdate()

            ->first();

        if (!$record) {
            return;
        }

        $this->notifyStudentGuardians(

            $institutionId,

            $studentId,

            'TRACKING_UPDATED',

            'Seguimiento diario disponible',

            'Consulta el seguimiento diario de tu hijo.',

            'daily_tracking',

            $record->id

        );
    }

    // ========================================
    // IDENTIFICAR TUTORES AUTORIZADOS
    // ========================================

    private function notifyStudentGuardians(
        string $institutionId,
        string $studentId,
        string $type,
        string $title,
        string $body,
        string $entityType,
        string $entityId
    ): void {

        $guardianIds = DB::table('student_guardians')

            ->where('institution_id', $institutionId)

            ->where('student_id', $studentId)

            ->where('status', 'ACTIVE')

            ->where('can_receive_notifications', true)

            ->distinct()

            ->pluck('guardian_user_id');

        $guardians = User::query()

            ->whereIn('id', $guardianIds)

            ->where('status', 'ACTIVE')

            ->get();

        foreach ($guardians as $guardian) {

            $authorized = $this->students

                ->query($guardian)

                ->where('s.id', $studentId)

                ->where(
                    's.institution_id',
                    $institutionId
                )

                ->where(
                    'sg.can_receive_notifications',
                    true
                )

                ->exists();

            if (!$authorized) {
                continue;
            }

            $this->createNotification(

                $institutionId,

                $guardian->id,

                $type,

                $title,

                $body,

                $entityType,

                $entityId

            );
        }
    }

    
    // ========================================
    // NOTIFICACIONES AUTORIZADAS
    // ========================================

    public function authorizedNotifications(User $user)
    {
        $institutionIds = $this->access
            ->activeInstitutionIds($user);

        $students = $this->students
            ->query($user)
            ->where('sg.can_receive_notifications', true)
            ->distinct()
            ->get();

        return DB::table('notifications')

            ->where('user_id', $user->id)

            ->whereNull('dismissed_at')

            ->where(function ($query) use (
                $user,
                $institutionIds,
                $students
            ) {

                // Notificaciones generales de la cuenta.

                $query->where(function ($system) {

                    $system
                        ->whereNull('institution_id')
                        ->whereNull('entity_type')
                        ->whereNull('entity_id');
                });

                // Notificaciones escolares autorizadas.

                $query->orWhere(function ($school) use (
                    $user,
                    $institutionIds,
                    $students
                ) {

                    $school->whereIn(
                        'institution_id',
                        $institutionIds
                    );

                    $school->where(function ($allowed) use (
                        $user,
                        $students
                    ) {

                        // Denegar por defecto.

                        $allowed->whereRaw('1 = 0');

                        foreach ($students as $student) {

                            // Tareas publicadas.

                            $allowed->orWhere(
                                function ($target) use ($student) {

                                    $target
                                        ->where(
                                            'institution_id',
                                            $student->institution_id
                                        )
                                        ->where(
                                            'entity_type',
                                            'task'
                                        )
                                        ->whereIn(
                                            'entity_id',
                                            $this->school
                                                ->tasks($student)
                                                ->select('t.id')
                                        );
                                }
                            );

                            // Calificaciones publicadas.

                            $allowed->orWhere(
                                function ($target) use ($student) {

                                    $target
                                        ->where(
                                            'institution_id',
                                            $student->institution_id
                                        )
                                        ->where(
                                            'entity_type',
                                            'grade'
                                        )
                                        ->whereIn(
                                            'entity_id',
                                            $this->school
                                                ->grades($student)
                                                ->select('gr.id')
                                        );
                                }
                            );

                            // Seguimiento diario.

                            $allowed->orWhere(
                                function ($target) use ($student) {

                                    $target
                                        ->where(
                                            'institution_id',
                                            $student->institution_id
                                        )
                                        ->where(
                                            'entity_type',
                                            'daily_tracking'
                                        )
                                        ->whereIn(
                                            'entity_id',
                                            DB::table('daily_tracking')
                                                ->where(
                                                    'institution_id',
                                                    $student->institution_id
                                                )
                                                ->where(
                                                    'student_id',
                                                    $student->id
                                                )
                                                ->select('id')
                                        );
                                }
                            );

                            // Avisos, eventos y mensajes.

                            $modules = [
                                'announcement' => 'announcements',
                                'event' => 'events',
                                'message' => 'messages',
                            ];

                            foreach (
                                $modules as $entityType => $module
                            ) {

                                $allowed->orWhere(
                                    function ($target) use (
                                        $user,
                                        $student,
                                        $entityType,
                                        $module
                                    ) {

                                        $target
                                            ->where(
                                                'institution_id',
                                                $student->institution_id
                                            )
                                            ->where(
                                                'entity_type',
                                                $entityType
                                            )
                                            ->whereIn(
                                                'entity_id',
                                                $this->school
                                                    ->communications(
                                                        $user,
                                                        $student,
                                                        $module
                                                    )
                                                    ->select('c.id')
                                            );
                                    }
                                );
                            }
                        }
                    });
                });
            });
    }

    // ========================================
    // CONTADOR GLOBAL DE NOTIFICACIONES
    // ========================================

    public function unreadCount(User $user): int
    {
        return $this->authorizedNotifications($user)
            ->whereNull('read_at')
            ->count();
    }


    private function createNotification(
        string $institutionId,
        string $userId,
        string $type,
        string $title,
        string $body,
        string $entityType,
        string $entityId
    ): void {

        $exists = DB::table('notifications')

            ->where('institution_id', $institutionId)

            ->where('user_id', $userId)

            ->where('notification_type', $type)

            ->where('entity_type', $entityType)

            ->where('entity_id', $entityId)

            ->exists();

        if ($exists) {
            return;
        }

        DB::table('notifications')->insert([

            'id' => (string) Str::uuid(),

            'institution_id' => $institutionId,

            'user_id' => $userId,

            'notification_type' => $type,

            'title' => $title,

            'body' => $body,

            'entity_type' => $entityType,

            'entity_id' => $entityId,

            'created_at' => now(),

            'read_at' => null,

            'delivered_at' => null,

        ]);
    }
}
