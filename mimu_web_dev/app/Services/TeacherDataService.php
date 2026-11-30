<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class TeacherDataService
{
    public function today(string $institutionId): string
    {
        $timezone = DB::table('institutions')
            ->where('id', $institutionId)
            ->value('time_zone');

        return Carbon::now(
            $timezone ?: 'America/Panama'
        )->toDateString();
    }

    public function assignments(
        string $teacherId,
        string $institutionId
    ) {
        $today = $this->today($institutionId);

        return DB::table('teaching_assignments as ta')
            ->join('groups as g', function ($join) {
                $join->on('g.id', '=', 'ta.group_id')
                    ->on(
                        'g.institution_id',
                        '=',
                        'ta.institution_id'
                    );
            })
            ->join('academic_periods as ap', function ($join) {
                $join->on(
                    'ap.id',
                    '=',
                    'ta.academic_period_id'
                )->on(
                    'ap.institution_id',
                    '=',
                    'ta.institution_id'
                );
            })
            ->where('ta.teacher_user_id', $teacherId)
            ->where('ta.institution_id', $institutionId)
            ->whereColumn(
                'g.academic_period_id',
                'ta.academic_period_id'
            )
            ->where('g.status', 'ACTIVE')
            ->where('ap.status', 'ACTIVE')
            ->whereDate('ap.start_date', '<=', $today)
            ->whereDate('ap.end_date', '>=', $today);
    }

    public function groups(
        string $teacherId,
        string $institutionId
    ): Collection {

        return $this->assignments(
            $teacherId,
            $institutionId
        )
            ->join('grade_levels as gl', function ($join) {
                $join->on('gl.id', '=', 'g.grade_id')
                    ->on(
                        'gl.institution_id',
                        '=',
                        'g.institution_id'
                    );
            })
            ->leftJoin('subjects as su', function ($join) {
                $join->on('su.id', '=', 'ta.subject_id')
                    ->on(
                        'su.institution_id',
                        '=',
                        'ta.institution_id'
                    );
            })
            ->select(
                'g.id',
                'g.name as group_name',
                'gl.name as grade_name',
                'gl.sort_order',
                'su.name as subject_name'
            )
            ->distinct()
            ->orderBy('gl.sort_order')
            ->orderBy('g.name')
            ->get()
            ->groupBy('id')
            ->map(function ($rows) {

                $group = $rows->first();

                return (object) [
                    'id' => $group->id,
                    'name' => $group->grade_name
                        . ' ' . $group->group_name,
                    'subjects' => $rows
                        ->pluck('subject_name')
                        ->map(fn ($name) =>
                            $name ?: 'Asignación general'
                        )
                        ->unique()
                        ->implode(', '),
                ];
            })
            ->values();
    }

    public function students(
        string $teacherId,
        string $institutionId
    ): Collection {

        $today = $this->today($institutionId);

        return $this->assignments(
            $teacherId,
            $institutionId
        )
            ->join('enrollments as e', function ($join) {
                $join->on('e.group_id', '=', 'g.id')
                    ->on(
                        'e.institution_id',
                        '=',
                        'g.institution_id'
                    );
            })
            ->join('students as s', function ($join) {
                $join->on('s.id', '=', 'e.student_id')
                    ->on(
                        's.institution_id',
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
            ->where('s.status', 'ACTIVE')
            ->where('e.status', 'ACTIVE')
            ->whereDate('e.start_date', '<=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('e.end_date')
                    ->orWhereDate(
                        'e.end_date',
                        '>=',
                        $today
                    );
            })
            ->select(
                's.id',
                's.name',
                's.last_name',
                'g.id as group_id',
                'g.name as group_name',
                'gl.name as grade_name'
            )
            ->distinct()
            ->orderBy('s.name')
            ->orderBy('s.last_name')
            ->get();
    }

    public function pendingStudents(
        Collection $students,
        string $institutionId
    ): Collection {

        $today = $this->today($institutionId);

        $studentIds = $students
            ->pluck('id')
            ->unique()
            ->values();

        $attendance = DB::table('attendance_records')
            ->where('institution_id', $institutionId)
            ->where('record_date', $today)
            ->whereIn('student_id', $studentIds)
            ->get(['student_id', 'group_id'])
            ->map(fn ($row) =>
                $row->student_id . ':' . $row->group_id
            );

        $tracking = DB::table('daily_tracking')
            ->where('institution_id', $institutionId)
            ->where('record_date', $today)
            ->whereIn('student_id', $studentIds)
            ->get(['student_id', 'group_id'])
            ->map(fn ($row) =>
                $row->student_id . ':' . $row->group_id
            );

        return $students->filter(
            function ($student) use (
                $attendance,
                $tracking
            ) {

                $key = $student->id
                    . ':' . $student->group_id;

                return !$attendance->contains($key)
                    || !$tracking->contains($key);
            }
        )->values();
    }

    public function pendingTasksCount(
        string $teacherId,
        string $institutionId,
        Collection $students
    ): int {

        $assignmentIds = $this->assignments(
            $teacherId,
            $institutionId
        )->pluck('ta.id');

        $studentIds = $students->pluck('id')->unique();

        return DB::table('task_assignments as tas')
            ->join('tasks as t', function ($join) {
                $join->on('t.id', '=', 'tas.task_id')
                    ->on(
                        't.institution_id',
                        '=',
                        'tas.institution_id'
                    );
            })
            ->where('t.institution_id', $institutionId)
            ->whereIn(
                't.teaching_assignment_id',
                $assignmentIds
            )
            ->whereIn('tas.student_id', $studentIds)
            ->where('t.publication_status', 'PUBLISHED')
            ->whereNotNull('t.published_at')
            ->where('t.published_at', '<=', now())
            ->where('tas.status', 'PENDING')
            ->count();
    }


    public function academicAssignments(
    string $teacherId,
    string $institutionId
): Collection {

    return $this->assignments(
        $teacherId,
        $institutionId
    )
        ->join('grade_levels as gl', function ($join) {
            $join->on('gl.id', '=', 'g.grade_id')
                ->on(
                    'gl.institution_id',
                    '=',
                    'g.institution_id'
                );
        })
        ->leftJoin('subjects as su', function ($join) {
            $join->on('su.id', '=', 'ta.subject_id')
                ->on(
                    'su.institution_id',
                    '=',
                    'ta.institution_id'
                );
        })
        ->select(
            'ta.id',
            'ta.group_id',
            'ta.subject_id',
            'gl.name as grade_name',
            'g.name as group_name',
            'su.name as subject_name'
        )
        ->orderBy('gl.sort_order')
        ->orderBy('g.name')
        ->orderBy('su.name')
        ->get()
        ->map(function ($assignment) {

            $assignment->label =
                $assignment->grade_name . ' '
                . $assignment->group_name . ' — '
                . ($assignment->subject_name
                    ?? 'Asignación general');

            return $assignment;
        });
}
}