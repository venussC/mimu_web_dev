<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentAccessService;
use App\Services\SchoolDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GradeController extends Controller
{
    public function index(
        Request $request,
        string $student,
        StudentAccessService $access,
        SchoolDataService $school
    ) {

        $user = $request->user();

        $record = $access->find(
            $user,
            $student
        );

        $grades = $school->grades($record)

            ->join(
                'teaching_assignments as tea',
                function ($join) {

                    $join->on(
                        'tea.id',
                        '=',
                        'a.teaching_assignment_id'
                    )->on(
                        'tea.institution_id',
                        '=',
                        'a.institution_id'
                    );
                }
            )

            ->join('subjects as su', function ($join) {

                $join->on(
                    'su.id',
                    '=',
                    'tea.subject_id'
                )->on(
                    'su.institution_id',
                    '=',
                    'tea.institution_id'
                );
            })

            ->leftJoin(
                'users as u',
                'u.id',
                '=',
                'gr.recorded_by'
            )

            ->leftJoin(
                'grade_reads as rd',
                function ($join) use ($user) {

                    $join->on(
                        'rd.grade_record_id',
                        '=',
                        'gr.id'
                    )->on(
                        'rd.institution_id',
                        '=',
                        'gr.institution_id'
                    )->where(
                        'rd.user_id',
                        '=',
                        $user->id
                    );
                }
            )

            ->select(
                'gr.id',
                'gr.score',
                'gr.comment',
                'gr.published_at',
                'a.id as assessment_id',
                'a.title',
                'a.description',
                'a.max_score',
                'a.assessment_date',
                'su.id as subject_id',
                'su.name as subject_name',
                'u.name as teacher_name',
                'u.last_name as teacher_last_name',
                'rd.read_at'
            )

            ->orderByDesc('gr.published_at')

            ->get();

        $subjects = $grades

            ->groupBy('subject_id')

            ->map(function ($items) {

                $first = $items->first();

                return [

                    'id' => $first->subject_id,

                    'name' => $first->subject_name,

                    'total_grades' => $items->count(),

                    'new_grades' => $items

                        ->whereNull('read_at')

                        ->count(),

                    'grades' => $items

                        ->map(function ($grade) {

                            return [

                                'id' => $grade->id,

                                'assessment_id' =>
                                    $grade->assessment_id,

                                'title' => $grade->title,

                                'description' =>
                                    $grade->description,

                                'score' =>
                                    (float) $grade->score,

                                'max_score' =>
                                    (float) $grade->max_score,

                                'comment' => $grade->comment,

                                'assessment_date' =>
                                    $grade->assessment_date,

                                'published_at' =>
                                    $grade->published_at,

                                'teacher_name' => trim(
                                    $grade->teacher_name . ' ' .
                                    $grade->teacher_last_name
                                ),

                                'is_read' =>
                                    $grade->read_at !== null,

                                'read_at' => $grade->read_at,

                            ];
                        })

                        ->values(),

                ];
            })

            ->values();

        return response()->json([

            'success' => true,

            'student_id' => $record->id,

            'total_grades' => $grades->count(),

            'new_grades' => $grades
                ->whereNull('read_at')
                ->count(),

            'subjects' => $subjects,

        ]);
    }

    public function markRead(
        Request $request,
        string $student,
        string $grade,
        StudentAccessService $access,
        SchoolDataService $school
    ) {

        $user = $request->user();

        return DB::transaction(function () use (
            $user,
            $student,
            $grade,
            $access,
            $school
        ) {

            $record = $access->find(
                $user,
                $student
            );

            $gradeRecord = $school->grades($record)

                ->where('gr.id', $grade)

                ->select(
                    'gr.id',
                    'gr.institution_id'
                )

                ->first();

            abort_unless(
                $gradeRecord,
                404,
                'Calificación no encontrada.'
            );

            DB::table('grade_reads')->insertOrIgnore([

                'grade_record_id' => $gradeRecord->id,

                'institution_id' =>
                    $gradeRecord->institution_id,

                'user_id' => $user->id,

                'read_at' => now(),

            ]);

            $remaining = $school

                ->unreadGrades($user, $record)

                ->count();

            return response()->json([

                'success' => true,

                'message' =>
                    'Calificación marcada como leída.',

                'grade_id' => $gradeRecord->id,

                'is_read' => true,

                'new_grades' => $remaining,

            ]);
        });
    }
}
