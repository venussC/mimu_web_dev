<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentAccessService;
use App\Services\SchoolDataService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class EventController extends Controller
{
    public function index(
        Request $request,
        string $student,
        StudentAccessService $access,
        SchoolDataService $school
    ) {

        $validated = $request->validate([

            'view' => [
                'nullable',
                'in:ACTIVE,ARCHIVED,ALL'
            ],

            'month' => [
                'nullable',
                'integer',
                'between:1,12'
            ],

            'year' => [
                'nullable',
                'integer',
                'between:2000,2100'
            ],

            'date' => [
                'nullable',
                'date_format:Y-m-d'
            ],

        ]);

        $view = $validated['view'] ?? 'ALL';

        $user = $request->user();

        $record = $access->find(
            $user,
            $student
        );

        $timezone = $record->time_zone
            ?: 'America/Panama';

        $today = now($timezone);

        $month = (int) (
            $validated['month'] ?? $today->month
        );

        $year = (int) (
            $validated['year'] ?? $today->year
        );

        if (!empty($validated['date'])) {

            $start = Carbon::parse(
                $validated['date'],
                $timezone
            )->startOfDay();

            $end = $start->copy()->endOfDay();

            $month = $start->month;

            $year = $start->year;

        } else {

            $start = Carbon::create(
                $year,
                $month,
                1,
                0,
                0,
                0,
                $timezone
            )->startOfMonth();

            $end = $start->copy()->endOfMonth();
        }

        $startUtc = $start->copy()->utc();

        $endUtc = $end->copy()->utc();

        $events = $school

            ->communications(
                $user,
                $record,
                'events'
            )

            ->when(
                $view === 'ACTIVE',
                fn ($q) => $q->whereNull('c.archived_at')
            )

            ->when(
                $view === 'ARCHIVED',
                fn ($q) => $q->whereNotNull('c.archived_at')
            )

            ->where(
                'c.starts_at',
                '<=',
                $endUtc
            )

            ->where(function ($query) use ($startUtc) {

                $query->where(
                    'c.ends_at',
                    '>=',
                    $startUtc
                )

                ->orWhere(function ($q) use ($startUtc) {

                    $q->whereNull('c.ends_at')

                        ->where(
                            'c.starts_at',
                            '>=',
                            $startUtc
                        );
                });
            })

            ->leftJoin(
                'users as u',
                'u.id',
                '=',
                'c.created_by'
            )

            ->select(
                'c.id',
                'c.title',
                'c.description',
                'c.event_type',
                'c.starts_at',
                'c.ends_at',
                'c.location',
                'c.archived_at',
                'u.name as author_name',
                'u.last_name as author_last_name'
            )

            ->orderBy('c.starts_at')

            ->get()

            ->map(function ($event) use ($timezone) {

                $startsAt = Carbon::parse(
                    $event->starts_at
                )->setTimezone($timezone);

                $endsAt = $event->ends_at

                    ? Carbon::parse(
                        $event->ends_at
                    )->setTimezone($timezone)

                    : null;

                return [

                    'id' => $event->id,

                    'is_archived' =>
                        $event->archived_at !== null,

                    'archived_at' =>
                        $event->archived_at,

                    'title' => $event->title,

                    'description' => $event->description,

                    'event_type' => $event->event_type,

                    'event_type_label' => match (
                        $event->event_type
                    ) {

                        'MEETING' => 'Reunión',

                        'ACTIVITY' => 'Actividad',

                        'REMINDER' => 'Recordatorio',

                        'SUBMISSION' => 'Entrega',

                        default => 'Evento',

                    },

                    'starts_at' =>
                        $startsAt->toIso8601String(),

                    'ends_at' =>
                        $endsAt?->toIso8601String(),

                    'date' =>
                        $startsAt->toDateString(),

                    'end_date' =>
                        $endsAt?->toDateString(),

                    'start_time' =>
                        $startsAt->format('H:i'),

                    'end_time' =>
                        $endsAt?->format('H:i'),

                    'location' => $event->location,

                    'author_name' => trim(
                        $event->author_name . ' ' .
                        $event->author_last_name
                    ),

                ];
            });

        // Fechas que Android debe resaltar
        // dentro del calendario.

        $eventDates = [];

        foreach ($events as $event) {

            $eventStart = Carbon::parse(
                $event['date'],
                $timezone
            )->startOfDay();

            $eventEnd = Carbon::parse(
                $event['end_date'] ?? $event['date'],
                $timezone
            )->startOfDay();

            $cursor = $eventStart->greaterThan($start)

                ? $eventStart->copy()

                : $start->copy()->startOfDay();

            $lastDay = $eventEnd->lessThan($end)

                ? $eventEnd->copy()

                : $end->copy()->startOfDay();

            while ($cursor->lessThanOrEqualTo($lastDay)) {

                $eventDates[] =
                    $cursor->toDateString();

                $cursor->addDay();
            }
        }

        $eventDates = array_values(
            array_unique($eventDates)
        );

        sort($eventDates);

        return response()->json([

            'success' => true,

            'student_id' => $record->id,

            'timezone' => $timezone,

            'month' => $month,

            'year' => $year,

            'selected_date' =>
                $validated['date'] ?? null,

            'total' => $events->count(),

            'event_dates' => $eventDates,

            'events' => $events,

        ]);
    }
}
