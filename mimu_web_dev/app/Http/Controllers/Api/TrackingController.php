<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TrackingController extends Controller
{
    public function index(
        Request $request,
        string $student,
        StudentAccessService $access
    ) {

        $validated = $request->validate([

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

        $record = $access->find(
            $request->user(),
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

        $query = DB::table('daily_tracking as dt')

            ->where(
                'dt.institution_id',
                $record->institution_id
            )

            ->where(
                'dt.student_id',
                $record->id
            );

        if (!empty($validated['date'])) {

            $query->whereDate(
                'dt.record_date',
                $validated['date']
            );

        } else {

            $query->whereBetween(
                'dt.record_date',
                [
                    $start->toDateString(),
                    $end->toDateString(),
                ]
            );
        }

        $records = $query

            ->leftJoin(
                'users as u',
                'u.id',
                '=',
                'dt.recorded_by'
            )

            ->leftJoin(
                'attendance_records as ar',
                function ($join) {

                    $join->on(
                        'ar.student_id',
                        '=',
                        'dt.student_id'
                    )->on(
                        'ar.institution_id',
                        '=',
                        'dt.institution_id'
                    )->on(
                        'ar.group_id',
                        '=',
                        'dt.group_id'
                    )->on(
                        'ar.record_date',
                        '=',
                        'dt.record_date'
                    );
                }
            )

            ->select(
                'dt.id',
                'dt.record_date',
                'dt.meal_status',
                'dt.mood_status',
                'dt.notes',
                'ar.status as attendance_status',
                'u.name as teacher_name',
                'u.last_name as teacher_last_name'
            )

            ->orderByDesc('dt.record_date')

            ->get()

            ->map(function ($tracking) {

                return [

                    'id' => $tracking->id,

                    'date' => $tracking->record_date,

                    'attendance_status' =>
                        $tracking->attendance_status,

                    'meal_status' =>
                        $tracking->meal_status,

                    'meal_label' => match (
                        $tracking->meal_status
                    ) {

                        'GOOD' => 'Comió bien',

                        'FAIR' => 'Comió regular',

                        'DID_NOT_EAT' => 'No comió',

                        default => 'Sin registrar',

                    },

                    'mood_status' =>
                        $tracking->mood_status,

                    'mood_label' => match (
                        $tracking->mood_status
                    ) {

                        'HAPPY' => 'Feliz',

                        'CHEERFUL' => 'Alegre',

                        'SAD' => 'Triste',

                        'ANGRY' => 'Enojado',

                        default => 'Sin registrar',

                    },

                    'notes' => $tracking->notes,

                    'teacher_name' => trim(
                        $tracking->teacher_name . ' ' .
                        $tracking->teacher_last_name
                    ),

                ];
            });

        return response()->json([

            'success' => true,

            'student_id' => $record->id,

            'month' => $month,

            'year' => $year,

            'date' => $validated['date'] ?? null,

            'total' => $records->count(),

            'records' => $records,

        ]);
    }
}
