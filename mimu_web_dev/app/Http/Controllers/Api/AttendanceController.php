<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AttendanceController extends Controller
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

            'status' => [
                'nullable',
                'in:PRESENT,LATE,ABSENT'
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

        $base = DB::table('attendance_records as ar')

            ->where(
                'ar.institution_id',
                $record->institution_id
            )

            ->where(
                'ar.student_id',
                $record->id
            )

            ->whereBetween('ar.record_date', [

                $start->toDateString(),

                $end->toDateString(),

            ]);

        $present = (clone $base)

            ->where('ar.status', 'PRESENT')

            ->count();

        $late = (clone $base)

            ->where('ar.status', 'LATE')

            ->count();

        $absent = (clone $base)

            ->where('ar.status', 'ABSENT')

            ->count();

        $total = $present + $late + $absent;

        $query = clone $base;

        if (!empty($validated['status'])) {

            $query->where(
                'ar.status',
                $validated['status']
            );
        }

        $records = $query

            ->leftJoin(
                'users as u',
                'u.id',
                '=',
                'ar.recorded_by'
            )

            ->select(
                'ar.id',
                'ar.record_date',
                'ar.status',
                'ar.notes',
                'u.name as teacher_name',
                'u.last_name as teacher_last_name'
            )

            ->orderByDesc('ar.record_date')

            ->get()

            ->map(function ($attendance) {

                return [

                    'id' => $attendance->id,

                    'date' => $attendance->record_date,

                    'status' => $attendance->status,

                    'status_label' => match (
                        $attendance->status
                    ) {

                        'PRESENT' => 'Presente',

                        'LATE' => 'Tardanza',

                        'ABSENT' => 'Ausente',

                        default => 'Sin registrar',

                    },

                    'notes' => $attendance->notes,

                    'teacher_name' => trim(
                        $attendance->teacher_name . ' ' .
                        $attendance->teacher_last_name
                    ),

                ];
            });

        return response()->json([

            'success' => true,

            'student_id' => $record->id,

            'month' => $month,

            'year' => $year,

            'summary' => [

                'total_registered' => $total,

                'present' => $present,

                'late' => $late,

                'absent' => $absent,

                'attendance_percentage' =>
                    $total > 0

                        ? round(
                            (($present + $late) / $total)
                            * 100,
                            2
                        )

                        : null,

            ],

            'records' => $records,

        ]);
    }
}
