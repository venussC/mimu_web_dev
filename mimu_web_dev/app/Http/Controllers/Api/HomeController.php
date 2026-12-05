<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentAccessService;
use App\Services\SchoolDataService;
use App\Services\AccountStateService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
        public function show(
        Request $request,
        string $student,
        StudentAccessService $access,
        SchoolDataService $school,
        AccountStateService $state,
        NotificationService $notifications
    ) {

        $user = $request->user();

        $record = $access->find(
            $user,
            $student
        );

        $timezone = $record->time_zone
            ?: 'America/Panama';

        $today = now($timezone)->toDateString();

        /*
        |--------------------------------------------------------------------------
        | Contadores de tareas
        |--------------------------------------------------------------------------
        */

        $pendingTasks = $school->tasks($record)

            ->where('ta.status', 'PENDING')

            ->count();

        $submittedTasks = $school->tasks($record)

            ->where('ta.status', 'SUBMITTED')

            ->count();

        /*
        |--------------------------------------------------------------------------
        | Notas nuevas
        |--------------------------------------------------------------------------
        */

        $newGrades = $school

            ->unreadGrades($user, $record)

            ->count();

        /*
        |--------------------------------------------------------------------------
        | Mensajes sin leer
        |--------------------------------------------------------------------------
        */

        $unreadMessages = $school

            ->unreadMessages($user, $record)

            ->count();

        /*
        |--------------------------------------------------------------------------
        | Asistencia del dia
        |--------------------------------------------------------------------------
        */

        $attendance = DB::table('attendance_records')

            ->where(
                'institution_id',
                $record->institution_id
            )

            ->where('student_id', $record->id)

            ->whereDate('record_date', $today)

            ->select(
                'record_date',
                'status',
                'notes'
            )

            ->orderByDesc('updated_at')

            ->first();

        /*
        |--------------------------------------------------------------------------
        | Seguimiento diario
        |--------------------------------------------------------------------------
        */

        $tracking = DB::table('daily_tracking')

            ->where(
                'institution_id',
                $record->institution_id
            )

            ->where('student_id', $record->id)

            ->whereDate('record_date', $today)

            ->select(
                'record_date',
                'meal_status',
                'mood_status',
                'notes'
            )

            ->orderByDesc('updated_at')

            ->first();

        /*
        |--------------------------------------------------------------------------
        | Avisos recientes
        |--------------------------------------------------------------------------
        */

        $announcements = $school

            ->communications(
                $user,
                $record,
                'announcements'
            )

            ->whereNull('c.archived_at')

            ->select(
                'c.id',
                'c.title',
                'c.message_body as description',
                'c.published_at'
            )

            ->orderByDesc('c.published_at')

            ->limit(3)

            ->get();

        /*
        |--------------------------------------------------------------------------
        | Proximo evento
        |--------------------------------------------------------------------------
        */

        $nextEvent = $school

            ->communications(
                $user,
                $record,
                'events'
            )

            ->whereNull('c.archived_at')

            ->where('c.starts_at', '>=', now())

            ->select(
                'c.id',
                'c.title',
                'c.description',
                'c.event_type',
                'c.starts_at',
                'c.ends_at',
                'c.location'
            )

            ->orderBy('c.starts_at')

            ->first();

        /*
        |--------------------------------------------------------------------------
        | Notificaciones de la cuenta
        |--------------------------------------------------------------------------
        */

                $unreadNotifications = $notifications
            ->unreadCount($user);

        /*
        |--------------------------------------------------------------------------
        | Respuesta para Android
        |--------------------------------------------------------------------------
        */

        return response()->json([

            'success' => true,

            'date' => $today,

            'timezone' => $timezone,

            'user' => $state->userData($user),

            'student' => $access->studentData(
                $record
            ),

            'counters' => [

                'pending_tasks' => $pendingTasks,

                'submitted_tasks' => $submittedTasks,

                'new_grades' => $newGrades,

                'unread_messages' => $unreadMessages,

                'unread_notifications' =>
                    $unreadNotifications,

            ],

            'attendance' => [

                'registered' => $attendance !== null,

                'status' => $attendance?->status,

                'notes' => $attendance?->notes,

                'record_date' => $today,

            ],

            'daily_tracking' => [

                'registered' => $tracking !== null,

                'meal_status' => $tracking?->meal_status,

                'mood_status' => $tracking?->mood_status,

                'notes' => $tracking?->notes,

                'record_date' => $today,

            ],

            'recent_announcements' => $announcements,

            'next_event' => $nextEvent,

        ]);
    }
}
