<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class StudentAccessService
{
    public function __construct(
        private AccountAccessService $access
    ) {}

    public function query(User $user)
    {
        $institutionIds = $this->access
            ->activeInstitutionIds($user);

        return DB::table('student_guardians as sg')

            ->join('students as s', function ($join) {

                $join->on('s.id', '=', 'sg.student_id')

                    ->on(
                        's.institution_id',
                        '=',
                        'sg.institution_id'
                    );
            })

            ->join(
                'institutions as i',
                'i.id',
                '=',
                's.institution_id'
            )

            ->where('sg.guardian_user_id', $user->id)

            ->where('sg.status', 'ACTIVE')

            ->where('s.status', 'ACTIVE')

            ->where('i.status', 'ACTIVE')

            ->whereIn(
                's.institution_id',
                $institutionIds
            )

            ->select(
                's.id',
                's.institution_id',
                's.internal_code',
                's.name',
                's.last_name',
                's.birth_date',
's.gender',
'sg.relationship',
                'sg.is_primary',
                'sg.can_receive_notifications',
                'i.name as institution_name',
                'i.time_zone'
            );
    }

    public function students(User $user): Collection
    {
        return $this->query($user)

            ->distinct()

            ->orderBy('s.name')

            ->get()

            ->map(
                fn ($student) =>
                    $this->studentData($student)
            );
    }

    public function find(
        User $user,
        string $studentId
    ) {
        $student = $this->query($user)

            ->where('s.id', $studentId)

            ->first();

        abort_unless(
            $student,
            404,
            'Estudiante no encontrado o no vinculado.'
        );

        return $student;
    }

    public function enrollments($student): Collection
    {
        $today = now(
            $student->time_zone ?: 'America/Panama'
        )->toDateString();

        return DB::table('enrollments as e')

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

            ->join('academic_periods as ap', function ($join) {

                $join->on(
                    'ap.id',
                    '=',
                    'g.academic_period_id'
                )

                    ->on(
                        'ap.institution_id',
                        '=',
                        'g.institution_id'
                    );
            })

            ->where(
                'e.institution_id',
                $student->institution_id
            )

            ->where('e.student_id', $student->id)

            ->where('e.status', 'ACTIVE')

            ->where('g.status', 'ACTIVE')

            ->where('ap.status', 'ACTIVE')

            ->whereDate('ap.start_date', '<=', $today)

            ->whereDate('ap.end_date', '>=', $today)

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
                'g.id as group_id',
                'g.name as group_name',
                'gl.id as grade_id',
                'gl.name as grade_name',
                'ap.id as academic_period_id'
            )

            ->distinct()

            ->get();
    }

    public function studentData($student): array
    {
        $groups = $this->enrollments($student);

        $group = $groups->first();

        return [

            'id' => $student->id,

            'institution_id' =>
                $student->institution_id,

            'institution_name' =>
                $student->institution_name,

            'internal_code' =>
                $student->internal_code,

            'name' => $student->name,

            'last_name' => $student->last_name,

            'full_name' => trim(
                $student->name . ' ' .
                $student->last_name
            ),

            'birth_date' => $student->birth_date,
'gender' => $student->gender,

            'relationship' => $student->relationship,

            'is_primary' => (bool) $student->is_primary,

            'can_receive_notifications' =>
                (bool) $student->can_receive_notifications,

            'grade_name' => $group?->grade_name,

            'group_name' => $group?->group_name,

            'group_id' => $group?->group_id,

            'groups' => $groups->values()->all(),

        ];
    }
}
