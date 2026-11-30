<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\TeacherDataService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(
        Request $request,
        TeacherDataService $data
    ): View {

        $teacher = $request->user();

        $institutionId = $request->session()
            ->get('institution_id');

        abort_unless($institutionId, 403);

        $groups = $data->groups(
            $teacher->id,
            $institutionId
        );

        $students = $data->students(
            $teacher->id,
            $institutionId
        );

        $pendingStudents = $data->pendingStudents(
            $students,
            $institutionId
        );

        $pendingTasksCount = $data->pendingTasksCount(
            $teacher->id,
            $institutionId,
            $students
        );

        return view('teacher.home', [
            'teacherName' => $teacher->name,

            'studentsCount' => $students
                ->pluck('id')
                ->unique()
                ->count(),

            'groupsCount' => $groups->count(),

            'groups' => $groups,

            'pendingStudents' => $pendingStudents,

            'pendingTasksCount' => $pendingTasksCount,
        ]);
    }
}