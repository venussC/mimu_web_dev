<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class TrackingController extends Controller
{
    public function index(Request $request)
    {
        $institutionId = $request->session()->get('institution_id');

        abort_unless($institutionId, 403);

        $timezone = DB::table('institutions')
            ->where('id', $institutionId)
            ->value('time_zone') ?? 'America/Panama';

        $today = Carbon::now($timezone)->toDateString();

        $request->validate([
            'date' => [
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:' . $today
            ],
            'group' => ['nullable', 'uuid'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $date = $request->input('date') ?: $today;
        $groupId = $request->input('group');
        $search = trim($request->input('search') ?? '');

        /*
        |--------------------------------------------------------------------------
        | Grupos disponibles
        |--------------------------------------------------------------------------
        */

        $groups = DB::table('groups as g')

            ->join('grade_levels as gl', function ($join) {
                $join->on('gl.id', '=', 'g.grade_id')
                    ->on(
                        'gl.institution_id',
                        '=',
                        'g.institution_id'
                    );
            })

            ->join('academic_periods as ap', function ($join) {
                $join->on('ap.id', '=', 'g.academic_period_id')
                    ->on(
                        'ap.institution_id',
                        '=',
                        'g.institution_id'
                    );
            })

            ->where('g.institution_id', $institutionId)

            ->whereDate('ap.start_date', '<=', $date)
            ->whereDate('ap.end_date', '>=', $date)

            ->select(
                'g.id',
                'g.name',
                'gl.name as grade_name'
            )

            ->orderBy('gl.sort_order')
            ->orderBy('g.name')
            ->get();

        if ($groupId) {
            abort_unless(
                $groups->contains('id', $groupId),
                404
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Estudiantes y registros diarios
        |--------------------------------------------------------------------------
        */

        $query = DB::table('enrollments as e')

            ->join('students as s', function ($join) {
                $join->on('s.id', '=', 'e.student_id')
                    ->on(
                        's.institution_id',
                        '=',
                        'e.institution_id'
                    );
            })

            ->join('groups as g', function ($join) {
                $join->on('g.id', '=', 'e.group_id')
                    ->on(
                        'g.institution_id',
                        '=',
                        'e.institution_id'
                    );
            })

            ->join('grade_levels as gl', function ($join) {
                $join->on('gl.id', '=', 'g.grade_id')
                    ->on(
                        'gl.institution_id',
                        '=',
                        'g.institution_id'
                    );
            })

            ->leftJoin(
                'attendance_records as ar',
                function ($join) use ($date) {

                    $join->on('ar.student_id', '=', 's.id')
                        ->on(
                            'ar.institution_id',
                            '=',
                            'e.institution_id'
                        )
                        ->on('ar.group_id', '=', 'g.id')
                        ->where('ar.record_date', '=', $date);
                }
            )

            ->leftJoin(
                'daily_tracking as dt',
                function ($join) use ($date) {

                    $join->on('dt.student_id', '=', 's.id')
                        ->on(
                            'dt.institution_id',
                            '=',
                            'e.institution_id'
                        )
                        ->on('dt.group_id', '=', 'g.id')
                        ->where('dt.record_date', '=', $date);
                }
            )

            ->leftJoin(
                'users as au',
                'au.id',
                '=',
                'ar.recorded_by'
            )

            ->leftJoin(
                'users as du',
                'du.id',
                '=',
                'dt.recorded_by'
            )

            ->where('e.institution_id', $institutionId)

            ->whereIn('g.id', $groups->pluck('id'))

            ->whereDate('e.start_date', '<=', $date)

            ->where(function ($query) use ($date) {
                $query->whereNull('e.end_date')
                    ->orWhereDate('e.end_date', '>=', $date);
            })

            ->when($date === $today, function ($query) {
                $query->where('e.status', 'ACTIVE')
                    ->where('s.status', 'ACTIVE')
                    ->where('g.status', 'ACTIVE');
            })

            ->select(
                's.id as student_id',
                's.name as student_name',
                's.last_name as student_last_name',

                'g.id as group_id',
                'g.name as group_name',
                'gl.name as grade_name',

                'ar.status as attendance_status',
                'ar.notes as attendance_notes',

                'dt.id as tracking_id',
                'dt.meal_status',
                'dt.mood_status',
                'dt.notes as tracking_notes',

                'au.name as attendance_teacher_name',
                'au.last_name as attendance_teacher_last_name',

                'du.name as tracking_teacher_name',
                'du.last_name as tracking_teacher_last_name'
            );

        /*
        |--------------------------------------------------------------------------
        | Filtro por grupo
        |--------------------------------------------------------------------------
        */

        if ($groupId) {
            $query->where('g.id', $groupId);
        }

        /*
        |--------------------------------------------------------------------------
        | Búsqueda por estudiante
        |--------------------------------------------------------------------------
        */

        if ($search !== '') {
            $query->where(function ($query) use ($search) {

                $query->where(
                    's.name',
                    'ilike',
                    '%' . $search . '%'
                )

                ->orWhere(
                    's.last_name',
                    'ilike',
                    '%' . $search . '%'
                )

                ->orWhereRaw(
                    "CONCAT(s.name, ' ', s.last_name) ILIKE ?",
                    ['%' . $search . '%']
                );
            });
        }

        $records = $query

            ->distinct()

            ->orderBy('grade_name')
            ->orderBy('group_name')
            ->orderBy('student_name')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Indicadores de asistencia
        |--------------------------------------------------------------------------
        */

        $total = $records->count();

        $present = $records
            ->where('attendance_status', 'PRESENT')
            ->count();

        $absent = $records
            ->where('attendance_status', 'ABSENT')
            ->count();

        $late = $records
            ->where('attendance_status', 'LATE')
            ->count();

        $pending = $records
            ->whereNull('attendance_status')
            ->count();

        $pendingTracking = $records
            ->whereNull('tracking_id')
            ->count();

        return view(
            'admin.tracking.index',
            compact(
                'groups',
                'records',
                'date',
                'today',
                'groupId',
                'search',
                'total',
                'present',
                'absent',
                'late',
                'pending',
                'pendingTracking'
            )
        );
    }
}
