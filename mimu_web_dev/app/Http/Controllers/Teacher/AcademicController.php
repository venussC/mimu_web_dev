<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\TeacherDataService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class AcademicController extends Controller
{
    public function index(
        Request $request,
        TeacherDataService $data
    ): View {

        $teacherId = $request->user()->id;

        $institutionId = $request->session()
            ->get('institution_id');

        abort_unless($institutionId, 403);

        $groups = $data->groups(
            $teacherId,
            $institutionId
        );

        $assignmentIds = $data->assignments(
            $teacherId,
            $institutionId
        )->pluck('ta.id');

        $tasksCount = DB::table('tasks')
            ->where('institution_id', $institutionId)
            ->whereIn('teaching_assignment_id', $assignmentIds)
            ->count();

        $assessmentsCount = DB::table('assessments')
            ->where('institution_id', $institutionId)
            ->whereIn('teaching_assignment_id', $assignmentIds)
            ->count();

        $gradesCount = DB::table('grade_records as gr')
            ->join('assessments as a', function ($join) {
                $join->on('a.id', '=', 'gr.assessment_id')
                    ->on(
                        'a.institution_id',
                        '=',
                        'gr.institution_id'
                    );
            })
            ->where('gr.institution_id', $institutionId)
            ->whereIn('a.teaching_assignment_id', $assignmentIds)
            ->count();

        return view('teacher.academic.index', [
            'groups' => $groups,
            'tasksCount' => $tasksCount,
            'assessmentsCount' => $assessmentsCount,
            'gradesCount' => $gradesCount,
        ]);
    }
}