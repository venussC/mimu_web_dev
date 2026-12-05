<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class SchoolDataService
{
    public function __construct(
        private StudentAccessService $students
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Tareas publicadas
    |--------------------------------------------------------------------------
    */

    public function tasks($student)
    {
        return DB::table('task_assignments as ta')

            ->join('tasks as t', function ($join) {

                $join->on('t.id', '=', 'ta.task_id')

                    ->on(
                        't.institution_id',
                        '=',
                        'ta.institution_id'
                    );
            })

            ->where(
                'ta.institution_id',
                $student->institution_id
            )

            ->where('ta.student_id', $student->id)

            ->where(
                't.publication_status',
                'PUBLISHED'
            )

            ->whereNotNull('t.published_at')

            ->where('t.published_at', '<=', now());
    }

    /*
    |--------------------------------------------------------------------------
    | Calificaciones publicadas
    |--------------------------------------------------------------------------
    */

    public function grades($student)
    {
        return DB::table('grade_records as gr')

            ->join('assessments as a', function ($join) {

                $join->on(
                    'a.id',
                    '=',
                    'gr.assessment_id'
                )

                    ->on(
                        'a.institution_id',
                        '=',
                        'gr.institution_id'
                    );
            })

            ->where(
                'gr.institution_id',
                $student->institution_id
            )

            ->where('gr.student_id', $student->id)

            ->whereNotNull('gr.published_at')

            ->where('gr.published_at', '<=', now());
    }

    /*
    |--------------------------------------------------------------------------
    | Calificaciones sin leer
    |--------------------------------------------------------------------------
    */

    public function unreadGrades(
        User $user,
        $student
    ) {
        return $this->grades($student)

            ->whereNotExists(
                function ($query) use ($user) {

                    $query->selectRaw('1')

                        ->from('grade_reads as rd')

                        ->whereColumn(
                            'rd.grade_record_id',
                            'gr.id'
                        )

                        ->whereColumn(
                            'rd.institution_id',
                            'gr.institution_id'
                        )

                        ->where(
                            'rd.user_id',
                            $user->id
                        );
                }
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Comunicaciones autorizadas
    |--------------------------------------------------------------------------
    */

    public function communications(
        User $user,
        $student,
        string $module
    ) {

        $config = match ($module) {

            'announcements' => [
                'announcements',
                'announcement_recipients',
                'announcement_id'
            ],

            'events' => [
                'events',
                'event_recipients',
                'event_id'
            ],

            'messages' => [
                'messages',
                'message_recipients',
                'message_id'
            ],

            default => throw new \InvalidArgumentException(
                'Modulo no valido.'
            ),
        };

        [$table, $recipients, $foreign] = $config;

        $groupIds = $this->students

            ->enrollments($student)

            ->pluck('group_id');

        $query = DB::table($table . ' as c')

            ->where(
                'c.institution_id',
                $student->institution_id
            )

            ->where(
                'c.publication_status',
                'PUBLISHED'
            )

            ->where(function ($query) {

                $query->whereNull('c.publish_at')

                    ->orWhere(
                        'c.publish_at',
                        '<=',
                        now()
                    );
            });

        if ($module !== 'events') {

            $query->whereNotNull('c.published_at')

                ->where(
                    'c.published_at',
                    '<=',
                    now()
                );
        }

        return $query->whereExists(

            function ($query) use (
                $user,
                $student,
                $groupIds,
                $recipients,
                $foreign
            ) {

                $query->selectRaw('1')

                    ->from($recipients . ' as r')

                    ->whereColumn(
                        'r.' . $foreign,
                        'c.id'
                    )

                    ->whereColumn(
                        'r.institution_id',
                        'c.institution_id'
                    )

                    ->where(function ($q) use (
                        $user,
                        $student,
                        $groupIds
                    ) {

                        // Toda la institucion.

                        $q->where(
                            'r.recipient_type',
                            'INSTITUTION'
                        )

                        // Grupo del estudiante.

                        ->orWhere(
                            function ($target) use ($groupIds) {

                                $target->where(
                                    'r.recipient_type',
                                    'GROUP'
                                )

                                ->whereIn(
                                    'r.group_id',
                                    $groupIds
                                );
                            }
                        )

                        // Estudiante especifico.

                        ->orWhere(
                            function ($target) use ($student) {

                                $target->where(
                                    'r.recipient_type',
                                    'STUDENT'
                                )

                                ->where(
                                    'r.student_id',
                                    $student->id
                                );
                            }
                        )

                        // Tutor especifico.

                        ->orWhere(
                            function ($target) use ($user) {

                                $target->where(
                                    'r.recipient_type',
                                    'USER'
                                )

                                ->where(
                                    'r.user_id',
                                    $user->id
                                );
                            }
                        );
                    });
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Mensajes sin leer
    |--------------------------------------------------------------------------
    */

        public function unreadMessages(
        User $user,
        $student
    ) {

        return $this->communications(
            $user,
            $student,
            'messages'
        )

        // Excluir mensajes que ya fueron leídos.

        ->whereNotExists(
            function ($query) use ($user) {

                $query->selectRaw('1')

                    ->from('message_reads as mr')

                    ->whereColumn(
                        'mr.message_id',
                        'c.id'
                    )

                    ->whereColumn(
                        'mr.institution_id',
                        'c.institution_id'
                    )

                    ->where(
                        'mr.user_id',
                        $user->id
                    );
            }
        )

        // Excluir mensajes archivados por el tutor.

        ->whereNotExists(
            function ($query) use ($user) {

                $query->selectRaw('1')

                    ->from('message_archives as ma')

                    ->whereColumn(
                        'ma.message_id',
                        'c.id'
                    )

                    ->whereColumn(
                        'ma.institution_id',
                        'c.institution_id'
                    )

                    ->where(
                        'ma.user_id',
                        $user->id
                    );
            }
        );
    }
}
